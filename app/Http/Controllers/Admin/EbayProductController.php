<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use App\Store\Models\Category;
use App\Models\InventoryShippingRate;
use App\Models\Pallet;

class EbayProductController extends Controller
{
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif'];
    private const DENVER_TIMEZONE = 'America/Denver';
    private const TEMP_DIR = 'ebay-product-temp';
    private const BASE_DIR = 'ebay-product';

    /**
     * Show a single product on a full page (view only).
     */
    public function show(string $folder)
    {
        $product = $this->productFromDirectory($this->basePath() . DIRECTORY_SEPARATOR . basename($folder));
        
        if (!$product) {
            abort(404, 'Product not found');
        }

        return view('admin.ebay.show', ['product' => $product]);
    }

    /**
     * Show edit page for a product.
     */
    public function editPage(string $folder)
    {
        $product = $this->productFromDirectory($this->basePath() . DIRECTORY_SEPARATOR . basename($folder));
        
        if (!$product) {
            abort(404, 'Product not found');
        }

        $categories = Category::all();

        return view('admin.ebay.edit', ['product' => $product, 'categories' => $categories]);
    }

    public function index(Request $request)
    {
        $search = trim($request->string('search')->toString());
        $status = strtolower(trim($request->string('status')->toString()));
        $status = in_array($status, ['draft', 'received', 'processing', 'completed', 'done', 'remaining', 'ebay', 'denver', 'both', 'abid', 'moses', 'sold'], true) ? $status : '';
        $folderTypeSearch = $request->string('folder_type')->toString();
        $folderTypeSearch = in_array($folderTypeSearch, ['Ebay', 'Denver', 'Both'], true) ? $folderTypeSearch : '';
        $userSearch = $request->string('user')->toString();
        $userSearch = in_array($userSearch, ['Abid', 'Moses'], true) ? $userSearch : '';
        $dateRange = $request->string('date_range')->toString();
        $validRanges = ['today', 'yesterday', 'week', 'this_week', 'last_week', 'month', 'this_month', 'last_month', '60days', '90days', 'this_year', 'last_year', 'custom'];
        $dateRange = in_array($dateRange, $validRanges, true) ? $dateRange : '';
        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();
        $categorySearch = trim($request->string('category')->toString());
        $subCategorySearch = trim($request->string('sub_category')->toString());
        $subSubCategorySearch = trim($request->string('sub_sub_category')->toString());

        $allProducts = $this->productsFromDisk();
        $products = $allProducts;

        // Apply filters
        // Auto-detect: if the search term looks like a URL, search ebay_link; otherwise search by name/folder
        if ($search !== '') {
            $needle = strtolower($search);
            $isLinkSearch = str_starts_with($needle, 'http') || str_starts_with($needle, 'www.');
            $products = array_values(array_filter($products, function ($product) use ($needle, $isLinkSearch) {
                if ($isLinkSearch) {
                    $haystack = strtolower($product['ebay_link'] ?? '');
                } else {
                    $haystack = strtolower(implode(' ', [
                        $product['folder_name'] ?? '',
                        $product['product_no'] ?? '',
                        '#' . ($product['product_no'] ?? ''),
                        'product #' . ($product['product_no'] ?? ''),
                        $product['folder'] ?? '',
                        $product['barcode'] ?? '',
                        $product['serial_number'] ?? '',
                        $product['location'] ?? '',
                        $product['folder_type'] ?? 'Ebay',
                        $product['user'] ?? '',
                        $product['category'] ?? '',
                        $product['sub_category'] ?? '',
                        $product['sub_sub_category'] ?? '',
                    ]));
                }
                return str_contains($haystack, $needle);
            }));
        }

        if ($status !== '') {
            $products = array_values(array_filter($products, function ($product) use ($status) {
                $marked = $product['marked'] ?? false;
                $sold   = $product['sold']   ?? false;
                $isBlinking = !empty($product['blinking']) || !empty($product['is_blinking']);
                $inventoryId = $product['inventory_id'] ?? null;
                $qty = (int) ($product['quantity'] ?? 0);
                $explicitStatus = $product['status'] ?? null;

                if ($isBlinking) {
                    $effectiveStatus = 'remaining';
                } elseif (!empty($explicitStatus)) {
                    $effectiveStatus = strtolower(trim((string) $explicitStatus));
                } elseif ($inventoryId) {
                    $effectiveStatus = $qty === 0 ? 'completed' : 'processing';
                } else {
                    $effectiveStatus = 'received';
                }

                if ($status === 'draft' || $status === 'received' || $status === 'processing' || $status === 'completed') {
                    return $effectiveStatus === $status;
                }
                if ($status === 'sold') {
                    return $sold === true;
                }
                if ($status === 'remaining') {
                    return in_array($effectiveStatus, ['remaining', 'issue reported'], true);
                }
                if ($status === 'done') {
                    return $marked === true || in_array($marked, ['ebay', 'denver', 'both', 'abid', 'moses'], true);
                }
                if ($status === 'ebay' || $status === 'abid') {
                    return $marked === 'ebay' || $marked === 'abid';
                }
                if ($status === 'denver' || $status === 'moses') {
                    return $marked === 'denver' || $marked === 'moses';
                }
                if ($status === 'both') {
                    return $marked === 'both' || $marked === true;
                }
                return true;
            }));
        }

        if ($dateRange !== '') {
            $now = $this->denverNow();
            $startCutoff = null;
            $endCutoff = null;

            switch ($dateRange) {
                case 'today':
                    $startCutoff = $now->startOfDay();
                    $endCutoff = $now->endOfDay();
                    break;
                case 'yesterday':
                    $startCutoff = $now->subDay()->startOfDay();
                    $endCutoff = $now->subDay()->endOfDay();
                    break;
                case 'week':
                case 'this_week':
                    $startCutoff = $now->startOfWeek();
                    $endCutoff = $now->endOfWeek();
                    break;
                case 'last_week':
                    $startCutoff = $now->subWeek()->startOfWeek();
                    $endCutoff = $now->subWeek()->endOfWeek();
                    break;
                case 'month':
                case 'this_month':
                    $startCutoff = $now->startOfMonth();
                    $endCutoff = $now->endOfMonth();
                    break;
                case 'last_month':
                    $startCutoff = $now->subMonth()->startOfMonth();
                    $endCutoff = $now->subMonth()->endOfMonth();
                    break;
                case '60days':
                    $startCutoff = $now->subDays(60)->startOfDay();
                    break;
                case '90days':
                    $startCutoff = $now->subDays(90)->startOfDay();
                    break;
                case 'this_year':
                    $startCutoff = $now->startOfYear();
                    $endCutoff = $now->endOfYear();
                    break;
                case 'last_year':
                    $startCutoff = $now->subYear()->startOfYear();
                    $endCutoff = $now->subYear()->endOfYear();
                    break;
                case 'custom':
                    if ($startDate !== '') {
                        try {
                            $startCutoff = \Carbon\Carbon::parse($startDate)->startOfDay();
                        } catch (\Exception $e) {}
                    }
                    if ($endDate !== '') {
                        try {
                            $endCutoff = \Carbon\Carbon::parse($endDate)->endOfDay();
                        } catch (\Exception $e) {}
                    }
                    break;
            }

            if ($startCutoff || $endCutoff) {
                $products = array_values(array_filter($products, function ($product) use ($startCutoff, $endCutoff) {
                    $createdAt = $product['created_at'] ?? null;
                    if (!$createdAt) return false;
                    try {
                        $pDate = \Carbon\Carbon::parse($createdAt);
                        if ($startCutoff && $pDate->lt($startCutoff)) {
                            return false;
                        }
                        if ($endCutoff && $pDate->gt($endCutoff)) {
                            return false;
                        }
                        return true;
                    } catch (\Exception $e) {
                        return false;
                    }
                }));
            }
        }

        if ($userSearch !== '') {
            $products = array_values(array_filter($products, function ($product) use ($userSearch) {
                return ($product['user'] ?? '') === $userSearch;
            }));
        }

        if ($folderTypeSearch !== '') {
            $products = array_values(array_filter($products, function ($product) use ($folderTypeSearch) {
                $type = $product['folder_type'] ?? 'Ebay';
                if ($folderTypeSearch === 'Both') {
                    return in_array($type, ['Ebay', 'Denver', 'Both'], true);
                }
                if ($folderTypeSearch === 'Ebay') {
                    return $type === 'Ebay' || $type === 'Both';
                }
                if ($folderTypeSearch === 'Denver') {
                    return $type === 'Denver' || $type === 'Both';
                }
                return $type === $folderTypeSearch;
            }));
        }

        if ($categorySearch !== '') {
            $catNeedle = strtolower($categorySearch);
            $products = array_values(array_filter($products, function ($product) use ($catNeedle) {
                return strtolower(trim((string) ($product['category'] ?? ''))) === $catNeedle;
            }));
        }

        if ($subCategorySearch !== '') {
            $subNeedle = strtolower($subCategorySearch);
            $products = array_values(array_filter($products, function ($product) use ($subNeedle) {
                return strtolower(trim((string) ($product['sub_category'] ?? ''))) === $subNeedle;
            }));
        }

        if ($subSubCategorySearch !== '') {
            $subSubNeedle = strtolower($subSubCategorySearch);
            $products = array_values(array_filter($products, function ($product) use ($subSubNeedle) {
                return strtolower(trim((string) ($product['sub_sub_category'] ?? ''))) === $subSubNeedle;
            }));
        }

        $stats = $this->statsForProducts($products);

        // Paginate results
        $currentPage = (int) ($request->input('page') ?: Paginator::resolveCurrentPage('page'));
        if ($currentPage < 1) {
            $currentPage = 1;
        }
        $perPage = (int) $request->input('per_page', 10);
        if ($perPage < 1 || $perPage > 100) {
            $perPage = 10;
        }

        $total = count($products);
        $currentItems = array_slice($products, ($currentPage - 1) * $perPage, $perPage);
        $currentItems = $this->enrichProductsWithClients($currentItems);

        $paginatedProducts = new LengthAwarePaginator(
            $currentItems,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.ebay.partials.products-list', ['products' => $paginatedProducts])->render(),
                'pagination_html' => view('admin.ebay.partials.pagination', ['products' => $paginatedProducts])->render(),
                'stats' => $stats,
            ]);
        }

        return view('admin.ebay.index', [
            'products' => $paginatedProducts,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'folderTypeSearch' => $folderTypeSearch,
            'userSearch' => $userSearch,
            'dateRange' => $dateRange,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'categorySearch' => $categorySearch,
            'subCategorySearch' => $subCategorySearch,
            'subSubCategorySearch' => $subSubCategorySearch,
            'categories' => Category::with('children.children')->whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    /**
     * Search product folders by image perceptual similarity.
     */
    public function imageSearch(Request $request)
    {
        $fileKey = $request->hasFile('image') ? 'image' : 'search_image';

        $request->validate([
            $fileKey => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png,image/gif,image/webp,image/heic,image/heif,application/octet-stream',
                'max:20480',
            ],
        ]);

        $searchImage = $request->file($fileKey);
        $searchRealPath = $searchImage->getRealPath();

        // Compute search image hash and MD5 ONCE for performance
        $searchHash = $this->perceptualHash($searchRealPath);
        $searchMD5 = $searchRealPath ? (md5_file($searchRealPath) ?: '') : '';

        if (!$searchHash) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This image format could not be processed for comparison. Please use JPG, PNG, WEBP, or GIF.',
                ], 422);
            }
            return back()->withErrors(['search_image' => 'This image format could not be processed for comparison. Please use JPG, PNG, WEBP, or GIF.']);
        }

        $allProducts = $this->productsFromDisk();

        $products = collect($allProducts)
            ->map(function ($product) use ($searchHash, $searchMD5) {
                $match = $this->bestImageMatch($product, $searchHash, $searchMD5);
                if (!$match) {
                    return null;
                }
                $product['similarity_match'] = $match;
                return $product;
            })
            ->filter(fn ($product) => $product && $product['similarity_match']['score'] >= 100)
            ->sortBy(fn ($product) => $product['similarity_match']['distance'])
            ->values()
            ->all();

        $stats = $this->statsForProducts($products);

        $currentPage = (int) ($request->input('page') ?: Paginator::resolveCurrentPage('page'));
        if ($currentPage < 1) {
            $currentPage = 1;
        }
        $perPage = 10;
        $total = count($products);
        $currentItems = array_slice($products, ($currentPage - 1) * $perPage, $perPage);
        $currentItems = $this->enrichProductsWithClients($currentItems);

        $paginatedProducts = new LengthAwarePaginator(
            $currentItems,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'success' => true,
                'html' => view('admin.ebay.partials.products-list', ['products' => $paginatedProducts])->render(),
                'pagination_html' => view('admin.ebay.partials.pagination', ['products' => $paginatedProducts])->render(),
                'stats' => $stats,
                'count' => $total,
                'matched_count' => $total,
                'image_name' => $searchImage->getClientOriginalName(),
            ]);
        }

        return view('admin.ebay.index', [
            'products' => $paginatedProducts,
            'stats' => $stats,
            'search' => '',
            'status' => '',
            'folderTypeSearch' => '',
            'userSearch' => '',
            'dateRange' => '',
            'startDate' => '',
            'endDate' => '',
            'imageSearch' => true,
            'imageSearchName' => $searchImage->getClientOriginalName(),
        ]);
    }

    private function bestImageMatch(array $product, string $searchHash, string $searchMD5 = ''): ?array
    {
        $best = null;

        foreach ($product['images'] as $image) {
            $imagePath = $product['path'] . DIRECTORY_SEPARATOR . $image['filename'];

            if (!File::isFile($imagePath)) {
                continue;
            }

            // Retrieve cached image hashes (MD5 & dHash) to avoid disk re-decoding
            $cachedHashes = $this->getImageHashes($imagePath);

            // Check exact file content hash match (instant 100% match)
            if ($searchMD5 !== '' && $cachedHashes['md5'] !== '' && $searchMD5 === $cachedHashes['md5']) {
                return [
                    'filename' => $image['filename'],
                    'original_name' => $image['original_name'] ?? $image['filename'],
                    'distance' => 0,
                    'score' => 100,
                ];
            }

            $hash = $cachedHashes['dhash'];

            if (!$hash) {
                continue;
            }

            $distance = $this->hammingDistance($searchHash, $hash);
            $score = max(0, (int) round(((64 - $distance) / 64) * 100));

            if (!$best || $distance < $best['distance']) {
                $best = [
                    'filename' => $image['filename'],
                    'original_name' => $image['original_name'] ?? $image['filename'],
                    'distance' => $distance,
                    'score' => $score,
                ];
                if ($score >= 100) {
                    break;
                }
            }
        }

        return $best;
    }

    private function getImageHashes(string $imagePath): array
    {
        static $hashCache = [];

        if (isset($hashCache[$imagePath])) {
            return $hashCache[$imagePath];
        }

        $mtime = File::lastModified($imagePath);
        $cacheKey = 'ebay_img_hash_' . md5($imagePath . '_' . $mtime);

        $hashes = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if (!$hashes || !is_array($hashes)) {
            $hashes = [
                'md5' => md5_file($imagePath) ?: '',
                'dhash' => $this->perceptualHash($imagePath) ?: '',
            ];
            \Illuminate\Support\Facades\Cache::put($cacheKey, $hashes, 86400 * 30);
        }

        $hashCache[$imagePath] = $hashes;
        return $hashes;
    }

    private function perceptualHash(string $path): ?string
    {
        $source = $this->imageResource($path);

        if (!$source) {
            return null;
        }

        $width = 9;
        $height = 8;
        $resized = imagecreatetruecolor($width, $height);

        if (!$resized) {
            imagedestroy($source);
            return null;
        }

        imagecopyresampled(
            $resized,
            $source,
            0,
            0,
            0,
            0,
            $width,
            $height,
            imagesx($source),
            imagesy($source)
        );

        $bits = '';

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width - 1; $x++) {
                $left = $this->grayValue($resized, $x, $y);
                $right = $this->grayValue($resized, $x + 1, $y);
                $bits .= $left > $right ? '1' : '0';
            }
        }

        imagedestroy($resized);
        imagedestroy($source);

        return $bits;
    }

    private function imageResource(string $path)
    {
        $mime = File::mimeType($path);

        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
            default => null,
        };
    }

    private function grayValue($image, int $x, int $y): int
    {
        $rgb = imagecolorat($image, $x, $y);
        $red = ($rgb >> 16) & 0xFF;
        $green = ($rgb >> 8) & 0xFF;
        $blue = $rgb & 0xFF;

        return (int) round(($red * 0.299) + ($green * 0.587) + ($blue * 0.114));
    }

    private function hammingDistance(string $first, string $second): int
    {
        $distance = 0;
        $length = min(strlen($first), strlen($second));

        for ($i = 0; $i < $length; $i++) {
            if ($first[$i] !== $second[$i]) {
                $distance++;
            }
        }

        return $distance + abs(strlen($first) - strlen($second));
    }

    /**
     * Store temporary uploaded images to allow instant creation later.
     */
    public function tempUpload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'images' => ['required', 'array', 'min:1'],
            'images.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/gif,image/webp,image/heic,image/heif',
                'max:20480', // 20MB max per image
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid image format or size.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $files = $request->file('images', []);
        $files = is_array($files) ? $files : [$files];
        $uploaded = [];

        $tempBase = public_path(self::TEMP_DIR);
        $this->safeEnsureDirectory($tempBase);

        foreach ($files as $file) {
            if (!$file->isValid()) continue;

            $tempId = Str::uuid()->toString();
            $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
            $originalName = $file->getClientOriginalName();
            $filename = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
            
            $targetDir = $tempBase . DIRECTORY_SEPARATOR . $tempId;
            $this->safeEnsureDirectory($targetDir);
            
            $file->move($targetDir, $filename);

            $uploaded[] = [
                'temp_id' => $tempId,
                'filename' => $filename,
                'original_name' => $originalName,
                'size' => File::size($targetDir . DIRECTORY_SEPARATOR . $filename),
                'url' => asset(self::TEMP_DIR . '/' . $tempId . '/' . $filename),
            ];
        }

        return response()->json([
            'success' => true,
            'uploaded' => $uploaded,
        ]);
    }

    /**
     * Create folder and save metadata + move images.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'folder_name' => ['required', 'string', 'max:255'],
            'condition' => ['required', 'string', 'in:New,Like New,Good,Fair,Poor,Used,Refurbished,Open Box'],
            'grade' => ['nullable', 'string', 'in:A,B,C,D,Parts'],
            'folder_type' => ['required', 'string', 'in:Ebay,Denver,Both'],
            'location' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'marked' => ['nullable', 'string', 'in:remaining,ebay,denver,both,abid,moses,0,1'],
            'user' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'numeric'],
            'parcel_length' => ['nullable', 'numeric'],
            'parcel_width' => ['nullable', 'numeric'],
            'parcel_height' => ['nullable', 'numeric'],
            'parcel_length' => ['nullable', 'numeric'],
            'parcel_width' => ['nullable', 'numeric'],
            'parcel_height' => ['nullable', 'numeric'],
            'parcel_weight' => ['nullable', 'numeric'],
            'value' => ['nullable', 'numeric'],
            'estimated_value' => ['nullable', 'numeric'],
            'temp_ids' => ['nullable', 'array'],
            'temp_ids.*' => ['string'],
            'category' => ['nullable', 'string', 'max:255'],
            'sub_category' => ['nullable', 'string', 'max:255'],
            'sub_sub_category' => ['nullable', 'string', 'max:255'],
            'ebay_link' => ['nullable', 'string', 'max:2048'],
            'website_link' => ['nullable', 'string', 'max:2048'],
            'social_media_1' => ['nullable', 'string', 'max:2048'],
            'social_media_2' => ['nullable', 'string', 'max:2048'],
            'social_media_3' => ['nullable', 'string', 'max:2048'],
        ]);

        $basePath = $this->basePath();
        $this->safeEnsureDirectory($basePath);

        $folderName = trim($data['folder_name']);
        
        // Generate unique folder name
        $slug = Str::slug($folderName) ?: 'product';
        $baseFolder = $this->denverNow()->format('Ymd_His') . '_' . $slug;
        $folder = $baseFolder;
        $counter = 2;
        while (File::exists($basePath . DIRECTORY_SEPARATOR . $folder)) {
            $folder = $baseFolder . '_' . $counter;
            $counter++;
        }

        $folderPath = $basePath . DIRECTORY_SEPARATOR . $folder;
        File::makeDirectory($folderPath, 0755, true);

        $images = [];
        $index = 0;
        
        if ($request->hasFile('images')) {
            $files = is_array($request->file('images')) ? $request->file('images') : [$request->file('images')];
            foreach ($files as $file) {
                if (!$file->isValid()) continue;

                $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
                if (!in_array($ext, self::IMAGE_EXTENSIONS, true)) continue;

                $originalName = $file->getClientOriginalName();
                $imageBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'image';
                $destFilename = sprintf('%02d_%s.%s', $index + 1, $imageBase, $ext);
                
                $file->move($folderPath, $destFilename);

                $images[] = [
                    'filename' => $destFilename,
                    'original_name' => $originalName,
                    'size' => File::size($folderPath . DIRECTORY_SEPARATOR . $destFilename),
                    'uploaded_at' => $this->denverNow()->toIso8601String(),
                ];
                $index++;
            }
        }

        $markedInput = $request->input('marked', 'remaining');
        if (in_array($markedInput, ['1', 'true', true], true)) {
            $markedInput = 'both';
        } elseif (in_array($markedInput, ['0', 'false', false, null, '', 'remaining'], true)) {
            $markedInput = 'remaining';
        }

        $createdAt = $this->denverNow()->toIso8601String();
        $metadata = [
            'folder' => $folder,
            'folder_name' => $folderName,
            'condition' => $data['condition'],
            'grade' => $data['grade'],
            'folder_type' => $data['folder_type'],
            'location' => trim($data['location'] ?? ''),
            'quantity' => (int) $data['quantity'],
            'notes' => trim($data['notes'] ?? ''),
            'marked' => $markedInput,
            'user' => $data['user'] ?? '',
            'serial_number' => trim($data['serial_number'] ?? ''),
            'weight' => $data['weight'] ?? '',
            'parcel_length' => $data['parcel_length'] ?? '',
            'parcel_width' => $data['parcel_width'] ?? '',
            'parcel_height' => $data['parcel_height'] ?? '',
            'parcel_weight' => $data['parcel_weight'] ?? '',
            'value' => $data['value'] ?? $data['estimated_value'] ?? '',
            'estimated_value' => $data['value'] ?? $data['estimated_value'] ?? '',
            'category' => $this->resolveCategoryName($data['category'] ?? ''),
            'sub_category' => $this->resolveCategoryName($data['sub_category'] ?? ''),
            'sub_sub_category' => $this->resolveCategoryName($data['sub_sub_category'] ?? ''),
            'ebay_link' => trim($data['ebay_link'] ?? ''),
            'website_link' => trim($data['website_link'] ?? ''),
            'social_media_1' => trim($data['social_media_1'] ?? ''),
            'social_media_2' => trim($data['social_media_2'] ?? ''),
            'social_media_3' => trim($data['social_media_3'] ?? ''),
            'product_no' => self::getNextProductNo(),
            'images' => $images,
            'status' => 'Received', // Default status for new eBay product listings
            'blinking' => false, // No alert by default
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        $this->clearStatsCache();

        return response()->json([
            'success' => true,
            'message' => 'Product folder created successfully.',
            'product' => $product,
            'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Update product details.
     */
    public function update(Request $request, string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $data = $request->validate([
            'folder_name' => ['required', 'string', 'max:255'],
            'condition' => ['required', 'string', 'in:New,Like New,Good,Fair,Poor,Used,Refurbished,Open Box'],
            'grade' => ['nullable', 'string', 'in:A,B,C,D,Parts'],
            'folder_type' => ['required', 'string', 'in:Ebay,Denver,Both'],
            'location' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'marked' => ['nullable', 'string', 'in:remaining,ebay,denver,both,abid,moses,0,1'],
            'user' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'numeric'],
            'parcel_length' => ['nullable', 'numeric'],
            'parcel_width' => ['nullable', 'numeric'],
            'parcel_height' => ['nullable', 'numeric'],
            'parcel_weight' => ['nullable', 'numeric'],
            'value' => ['nullable', 'numeric'],
            'estimated_value' => ['nullable', 'numeric'],
            'category' => ['nullable', 'string', 'max:255'],
            'sub_category' => ['nullable', 'string', 'max:255'],
            'sub_sub_category' => ['nullable', 'string', 'max:255'],
            'ebay_link' => ['nullable', 'string', 'max:2048'],
            'website_link' => ['nullable', 'string', 'max:2048'],
            'social_media_1' => ['nullable', 'string', 'max:2048'],
            'social_media_2' => ['nullable', 'string', 'max:2048'],
            'social_media_3' => ['nullable', 'string', 'max:2048'],
        ]);

        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        $markedInput = $request->input('marked', 'remaining');
        if (in_array($markedInput, ['1', 'true', true], true)) {
            $markedInput = 'both';
        } elseif (in_array($markedInput, ['0', 'false', false, null, '', 'remaining'], true)) {
            $markedInput = 'remaining';
        }

        $metadata['folder_name'] = trim($data['folder_name']);
        $metadata['condition'] = $data['condition'];
        $metadata['grade'] = $data['grade'];
        $metadata['folder_type'] = $data['folder_type'];
        $metadata['location'] = trim($data['location'] ?? '');
        $metadata['quantity'] = (int) $data['quantity'];
        $metadata['notes'] = trim($data['notes'] ?? '');
        $metadata['marked'] = $markedInput;
        $metadata['user'] = $data['user'] ?? '';
        $metadata['serial_number'] = trim($data['serial_number'] ?? '');
        $metadata['weight'] = $data['weight'] ?? '';
        $metadata['parcel_length'] = $data['parcel_length'] ?? '';
        $metadata['parcel_width'] = $data['parcel_width'] ?? '';
        $metadata['parcel_height'] = $data['parcel_height'] ?? '';
        $metadata['parcel_weight'] = $data['parcel_weight'] ?? '';
        if (array_key_exists('value', $data) || array_key_exists('estimated_value', $data)) {
            $metadata['value'] = $data['value'] ?? $data['estimated_value'] ?? '';
            $metadata['estimated_value'] = $metadata['value'];
        }
        if (array_key_exists('category', $data)) {
            $metadata['category'] = $this->resolveCategoryName($data['category'] ?? '');
        }
        if (array_key_exists('sub_category', $data)) {
            $metadata['sub_category'] = $this->resolveCategoryName($data['sub_category'] ?? '');
        }
        if (array_key_exists('sub_sub_category', $data)) {
            $metadata['sub_sub_category'] = $this->resolveCategoryName($data['sub_sub_category'] ?? '');
        }
        $metadata['ebay_link'] = trim($data['ebay_link'] ?? '');
        $metadata['website_link'] = trim($data['website_link'] ?? '');
        $metadata['social_media_1'] = trim($data['social_media_1'] ?? '');
        $metadata['social_media_2'] = trim($data['social_media_2'] ?? '');
        $metadata['social_media_3'] = trim($data['social_media_3'] ?? '');
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        $this->clearStatsCache();

        // If it's an AJAX request, return JSON
        if ($request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Product updated successfully.',
                'product' => $product,
                'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
                'stats' => $this->fastStats(),
            ]);
        }

        // Otherwise, redirect to show page
        return redirect()->route('admin.ebay-products.show', ['folder' => $folder])->with('success', 'Product updated successfully.');
    }

    public function updateStatus(Request $request, string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $status = $request->input('status');
        if (!in_array($status, ['Draft', 'Received', 'Processing', 'Completed', 'Remaining', 'Issue Reported'])) {
            return response()->json(['success' => false, 'message' => 'Invalid status value.'], 400);
        }

        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        // Update status in metadata
        $metadata['status'] = $status;
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        $this->clearStatsCache();

        return response()->json([
            'success' => true,
            'message' => "Status updated to {$status}.",
            'product' => $product,
            'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Toggle the marked (Done) status.
     */
    public function toggleMark(string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        $current = $metadata['marked'] ?? false;
        // Cycle: remaining/false ➔ abid ➔ moses ➔ both ➔ remaining
        if ($current === false || $current === 'remaining') {
            $newMarked = 'abid';
        } elseif ($current === 'ebay' || $current === 'abid' || $current === 1) {
            $newMarked = 'moses';
        } elseif ($current === 'denver' || $current === 'moses' || $current === 2) {
            $newMarked = 'both';
        } else {
            $newMarked = 'remaining';
        }
        $metadata['marked'] = $newMarked;
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        $this->clearStatsCache();

        return response()->json([
            'success' => true,
            'marked' => $newMarked,
            'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Toggle the blinking red alert status.
     */
    public function toggleBlink(Request $request, string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        if ($request->has('blinking')) {
            $newBlinking = filter_var($request->input('blinking'), FILTER_VALIDATE_BOOLEAN);
        } else {
            $newBlinking = empty($metadata['blinking']);
        }

        $metadata['blinking'] = $newBlinking;
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        return response()->json([
            'success' => true,
            'blinking' => $newBlinking,
            'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Send product issue alert email to Sal and update blinking status.
     */
    public function sendIssueAlert(Request $request, string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Product folder not found.'], 404);
        }

        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        $rawRecipient = trim((string) $request->input('recipient', 'sal@it-investmentrecoveries.com'));
        if ($rawRecipient === '') {
            $rawRecipient = 'sal@it-investmentrecoveries.com';
        }

        $recipients = collect(preg_split('/[,;]+/', $rawRecipient))
            ->map(fn ($email) => trim((string) $email))
            ->filter(fn ($email) => $email !== '')
            ->values();

        if ($recipients->isEmpty() || $recipients->contains(fn ($email) => !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            return response()->json([
                'success' => false,
                'mail_sent' => false,
                'message' => 'Please enter a valid recipient email address.',
            ], 422);
        }

        $recipientList = $recipients->all();
        $recipientDisplay = implode(', ', $recipientList);

        $issueMessage = trim((string) $request->input('message', ''));
        $subject = trim((string) $request->input('subject', ''));
        $setBlinking = $request->has('blinking')
            ? filter_var($request->input('blinking'), FILTER_VALIDATE_BOOLEAN)
            : true;

        $metadata['blinking'] = $setBlinking;
        if ($issueMessage !== '') {
            $metadata['last_issue_message'] = $issueMessage;
        }
        $metadata['last_alert_sent_at'] = $this->denverNow()->toIso8601String();
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);
        $emailProduct = $product;
        $emailProduct['category'] = $this->resolveCategoryName($product['category'] ?? '');
        $emailProduct['sub_category'] = $this->resolveCategoryName($product['sub_category'] ?? '');

        $reporterName = auth()->user()?->name ?? 'Admin Staff';
        $reporterEmail = auth()->user()?->email;
        $mailSuccess = false;
        $mailError = null;

        try {
            \Illuminate\Support\Facades\Mail::to($recipientList)->send(
                new \App\Mail\EbayProductIssueAlert(
                    $emailProduct,
                    $issueMessage,
                    $subject,
                    $reporterName,
                    $reporterEmail,
                    $recipientDisplay,
                    $setBlinking
                )
            );
            $mailSuccess = true;
            \Log::info("Issue alert email sent for eBay product {$folder}", [
                'recipients' => $recipientList,
                'mailer' => config('mail.default'),
            ]);
        } catch (\Throwable $e) {
            \Log::error("Failed to send issue alert email for eBay product {$folder}: " . $e->getMessage(), [
                'recipients' => $recipientList,
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'exception' => $e,
            ]);
            $mailError = $e->getMessage();
        }

        $cardHtml = view('admin.ebay.partials.product-card', ['product' => $product])->render();

        if (!$mailSuccess) {
            return response()->json([
                'success' => false,
                'mail_sent' => false,
                'mail_error' => $mailError,
                'message' => "Failed to send email to {$recipientDisplay}: {$mailError}",
                'blinking' => $metadata['blinking'],
                'product' => $product,
                'html' => $cardHtml,
                'stats' => $this->fastStats(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'mail_sent' => true,
            'mail_error' => null,
            'message' => "Issue alert email sent to {$recipientDisplay} successfully!",
            'blinking' => $metadata['blinking'],
            'product' => $product,
            'html' => $cardHtml,
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Delete product folder.
     */
    public function destroy(string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $trashPath = public_path('ebay-product-trash');
        $this->safeEnsureDirectory($trashPath);
        $trashedFolderPath = $trashPath . DIRECTORY_SEPARATOR . basename($folder) . '_' . time();
        File::moveDirectory($folderPath, $trashedFolderPath, true);
        File::put($trashedFolderPath . DIRECTORY_SEPARATOR . '.trashed_at', now()->toDateTimeString());

        $this->clearStatsCache();

        return response()->json([
            'success' => true,
            'message' => 'Product folder moved to trash successfully.',
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Delete single image inside product folder.
     */
    public function deleteImage(string $folder, string $filename)
    {
        $folder = basename($folder);
        $filename = basename($filename);
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . $folder;
        $filePath = $folderPath . DIRECTORY_SEPARATOR . $filename;

        if (!File::isDirectory($folderPath) || !File::isFile($filePath)) {
            return response()->json(['success' => false, 'message' => 'File not found.'], 404);
        }

        File::delete($filePath);

        // Update metadata.json
        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        $existingImages = $metadata['images'] ?? [];
        $metadata['images'] = array_values(array_filter($existingImages, function($img) use ($filename) {
            return basename($img['filename']) !== $filename;
        }));
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        $this->clearStatsCache();

        return response()->json([
            'success' => true,
            'message' => 'Image deleted successfully.',
            'product' => $product,
            'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Upload additional images to an existing product folder (supports temp ids).
     */
    public function uploadImages(Request $request, string $folder)
    {
        $folder = basename($folder);
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . $folder;

        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['file', 'max:20480'],
        ]);

        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }

        $images = $metadata['images'] ?? [];
        $index = count($images);
        
        if ($request->hasFile('images')) {
            $files = is_array($request->file('images')) ? $request->file('images') : [$request->file('images')];
            foreach ($files as $file) {
                if (!$file->isValid()) continue;

                $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
                if (!in_array($ext, self::IMAGE_EXTENSIONS, true)) continue;

                $originalName = $file->getClientOriginalName();
                $imageBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'image';
                $destFilename = sprintf('%02d_%s.%s', $index + 1, $imageBase, $ext);
                
                $file->move($folderPath, $destFilename);

                $images[] = [
                    'filename' => $destFilename,
                    'original_name' => $originalName,
                    'size' => File::size($folderPath . DIRECTORY_SEPARATOR . $destFilename),
                    'uploaded_at' => $this->denverNow()->toIso8601String(),
                ];
                $index++;
            }
        }

        $metadata['images'] = $images;
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();

        $this->writeMetadata($folderPath, $metadata);

        $product = $this->productFromDirectory($folderPath);

        $this->clearStatsCache();

        return response()->json([
            'success' => true,
            'message' => 'Images uploaded successfully.',
            'product' => $product,
            'html' => view('admin.ebay.partials.product-card', ['product' => $product])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    public function prepareToInventory(string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $product = $this->productFromDirectory($folderPath);

        $imageUrl = fn ($filename) => asset('ebay-product/' . rawurlencode($product['folder']) . '/' . rawurlencode($filename));

        $imagesList = array_map(function ($img) use ($imageUrl) {
            return [
                'filename' => $img['filename'],
                'url' => $imageUrl($img['filename']),
            ];
        }, $product['images'] ?? []);

        $productName = $product['product_name'] ?? '';
        $userAssigned = $product['user'] ?? '';
        if ($userAssigned && strtolower(trim($productName)) === strtolower(trim($userAssigned))) {
            $productName = '';
        }

        $categoryId = null;
        $subCategoryId = null;
        $subSubCategoryId = null;

        $catName = trim((string) ($product['category'] ?? ''));
        $subCatName = trim((string) ($product['sub_category'] ?? ''));
        $subSubCatName = trim((string) ($product['sub_sub_category'] ?? ''));

        if ($catName !== '') {
            $rootCat = Category::whereNull('parent_id')
                ->whereRaw('LOWER(name) = ?', [strtolower($catName)])
                ->first();
            if ($rootCat) {
                $categoryId = $rootCat->id;
                if ($subCatName !== '') {
                    $subCat = Category::where('parent_id', $rootCat->id)
                        ->whereRaw('LOWER(name) = ?', [strtolower($subCatName)])
                        ->first();
                    if ($subCat) {
                        $subCategoryId = $subCat->id;
                        if ($subSubCatName !== '') {
                            $subSubCat = Category::where('parent_id', $subCat->id)
                                ->whereRaw('LOWER(name) = ?', [strtolower($subSubCatName)])
                                ->first();
                            if ($subSubCat) {
                                $subSubCategoryId = $subSubCat->id;
                            }
                        }
                    }
                }
            }
        }

        $palletsList = Pallet::select('id', 'barcode_number')
            ->orderBy('barcode_number', 'asc')
            ->get();

        $barcode = trim((string) ($product['barcode'] ?? ''));
        $matchedPallet = $barcode !== ''
            ? $palletsList->firstWhere('barcode_number', $barcode)?->barcode_number
            : null;

        return response()->json([
            'success' => true,
            'item' => [
                'id' => $product['folder'],
                'folder' => $product['folder'],
                'product_no' => $product['product_no'] ?? '',
                'folder_type' => $product['folder_type'] ?? 'Ebay',
                'product_name' => $product['product_name'] ?? '',
                'condition' => $product['condition'] ?? '',
            ],
            'pallets_list' => $palletsList,
            'inventoryData' => [
                'name' => $product['product_name'] ?? '',
                'barcode' => $barcode,
                'pallet_number' => $matchedPallet ?? '',
                'brand_category' => $productName,
                'put_away_location' => $product['location'] ?? '',
                'quantity' => $product['quantity'] ?? 1,
                'notes' => $product['notes'] ?? '',
                'condition' => $product['condition'] ?? '',
                'price' => $product['value'] ?? $product['estimated_value'] ?? 0,
                'images' => $imagesList,
                'customer_name' => $product['client_name'] ?: ($product['client_company'] ?? ''),
                'customer_phone' => $product['client_phone'] ?? '',
                'customer_email' => $product['client_email'] ?? '',
                'device_type' => $product['product_name'] ?? '',
                'device_specs' => '',
                'operating_system' => '',
                'status' => 'In Stock',
                'serial_number' => $product['serial_number'] ?? '',
                'category' => $catName,
                'sub_category' => $subCatName,
                'sub_sub_category' => $subSubCatName,
                'category_id' => $categoryId,
                'sub_category_id' => $subCategoryId,
                'sub_sub_category_id' => $subSubCategoryId,
                'parcel_length' => $product['parcel_length'] ?? '',
                'parcel_width' => $product['parcel_width'] ?? '',
                'parcel_height' => $product['parcel_height'] ?? '',
                'parcel_weight' => $product['parcel_weight'] ?? '',
            ]
        ]);
    }

    public function saveToInventory(Request $request, string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $product = $this->productFromDirectory($folderPath);
        $selectedQty = (int) $request->input('quantity', 0);

        if ($selectedQty <= 0) {
            return response()->json(['error' => 'Quantity must be greater than 0.'], 422);
        }

        if ($selectedQty > $product['quantity']) {
            return response()->json(['error' => "Only {$product['quantity']} item(s) are available."], 422);
        }

        try {
            $repairPhotosPaths = [];
            $this->safeEnsureDirectory(public_path('repair'));

            if ($request->hasFile('repair_photos')) {
                foreach ($request->file('repair_photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        try {
                            $ext = $photo->getClientOriginalExtension() ?: 'jpg';
                            $filename = time() . '_' . uniqid() . '.' . $ext;
                            $photo->move(public_path('repair'), $filename);
                            $repairPhotosPaths[] = 'repair/' . $filename;
                        } catch (\Exception $e) {
                            \Log::warning('Failed to upload repair photo: ' . $e->getMessage());
                        }
                    }
                }
            } elseif ($request->has('kept_ebay_photos_present')) {
                $keptFilenames = $request->input('kept_ebay_photos', []);
                if (is_array($keptFilenames)) {
                    $validFilenames = collect($product['images'] ?? [])->pluck('filename')->all();
                    foreach ($keptFilenames as $fn) {
                        $base = basename((string) $fn);
                        if (!in_array($base, $validFilenames, true)) {
                            continue;
                        }
                        $sourcePath = $folderPath . DIRECTORY_SEPARATOR . $base;
                        if (File::isFile($sourcePath)) {
                            $newFilename = time() . '_' . uniqid() . '.' . pathinfo($base, PATHINFO_EXTENSION);
                            $destPath = public_path('repair') . DIRECTORY_SEPARATOR . $newFilename;
                            File::copy($sourcePath, $destPath);
                            $repairPhotosPaths[] = 'repair/' . $newFilename;
                        }
                    }
                }
            } else {
                // Include images from the Ebay product folder only if no custom photos submitted
                foreach ($product['images'] as $img) {
                    $sourcePath = $folderPath . DIRECTORY_SEPARATOR . $img['filename'];
                    if (File::isFile($sourcePath)) {
                        $newFilename = time() . '_' . uniqid() . '.' . pathinfo($img['filename'], PATHINFO_EXTENSION);
                        $destPath = public_path('repair') . DIRECTORY_SEPARATOR . $newFilename;
                        File::copy($sourcePath, $destPath);
                        $repairPhotosPaths[] = 'repair/' . $newFilename;
                    }
                }
            }

            $priceValue = $request->filled('price') ? (float) $request->input('price') : 0;
            $lotInfo = $request->input('lot_info');
            if (empty($lotInfo) && !empty($product['product_no'])) {
                $lotInfo = 'Refurb/E-commerce Product #' . $product['product_no'];
            }

            $inventoryRecord = \App\Models\Inventory::create([
                'name' => $request->input('name') ?: ($request->input('brand_category') ?: $product['product_name']),
                'intake_type' => 'Denver',
                'repair_photos' => $repairPhotosPaths,
                'condition_status' => $product['condition'],
                'technician' => $request->input('technician', ''),
                'customer_phone' => $request->input('customer_phone', ''),
                'customer_email' => $request->input('customer_email', ''),
                'device_type' => $request->input('device_type', ''),
                'category' => $request->input('category', ''),
                'sub_category' => $request->input('sub_category', ''),
                'sub_sub_category' => $request->input('sub_sub_category', ''),
                'category_id' => $request->input('category_id') ?: null,
                'sub_category_id' => $request->input('sub_category_id') ?: null,
                'sub_sub_category_id' => $request->input('sub_sub_category_id') ?: null,
                'brand_category' => $request->input('brand_category', ''),
                'price' => $priceValue,
                'estimated_value' => $priceValue,
                'quantity' => $selectedQty,
                'lot_info' => $lotInfo ?? '',
                'serial_number' => $request->input('serial_number', ''),
                'status' => $request->input('status', 'In Stock'),
                'pallet_number' => $request->input('pallet_number') ?: null,
                'pallet_info' => $request->input('pallet_info', ''),
                'device_specs' => $request->input('device_specs', ''),
                'operating_system' => $request->input('operating_system', ''),
                'notes' => $request->input('notes', $product['notes']),
                'put_away_location' => $request->input('put_away_location', $product['location']),
                'barcode' => $request->input('barcode', ''),
            ]);

            $hasParcel = $request->filled('parcel_length')
                || $request->filled('parcel_width')
                || $request->filled('parcel_height')
                || $request->filled('parcel_weight');

            if ($hasParcel) {
                $parcelData = [
                    'parcel_length' => $request->filled('parcel_length') ? (float) $request->input('parcel_length') : null,
                    'parcel_width'  => $request->filled('parcel_width') ? (float) $request->input('parcel_width') : null,
                    'parcel_height' => $request->filled('parcel_height') ? (float) $request->input('parcel_height') : null,
                    'parcel_weight' => $request->filled('parcel_weight') ? (float) $request->input('parcel_weight') : null,
                    'distance_unit' => $request->input('parcel_distance_unit') ?: ($request->input('distance_unit') ?: 'in'),
                    'mass_unit'     => $request->input('parcel_mass_unit') ?: ($request->input('mass_unit') ?: 'lb'),
                ];
                InventoryShippingRate::create(array_merge($parcelData, [
                    'inventory_id' => $inventoryRecord->id,
                    'shippo_rate_payload' => [
                        'parcel' => [
                            'length'        => $parcelData['parcel_length'],
                            'width'         => $parcelData['parcel_width'],
                            'height'        => $parcelData['parcel_height'],
                            'weight'        => $parcelData['parcel_weight'],
                            'distance_unit' => $parcelData['distance_unit'],
                            'mass_unit'     => $parcelData['mass_unit'],
                        ],
                    ],
                ]));
            }

            $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
            $metadata = [];
            if (File::isFile($metadataPath)) {
                $metadata = json_decode(File::get($metadataPath), true) ?: [];
            }
            $metadata['quantity'] = max(0, $product['quantity'] - $selectedQty);
            $metadata['inventory_id'] = $inventoryRecord->id;
            $metadata['updated_at'] = $this->denverNow()->toIso8601String();
            $this->writeMetadata($folderPath, $metadata);

            $this->clearStatsCache();

            return response()->json([
                'success' => true,
                'message' => "Item successfully added to Inventory!",
            ]);
        } catch (\Exception $e) {
            \Log::error($e->getMessage());
            return response()->json(['error' => 'Database Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Mark an inventory item as sold (set quantity to 0).
     */
    public function markAsSold(string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $product = $this->productFromDirectory($folderPath);
        $inventoryId = $product['inventory_id'] ?? null;

        if (!$inventoryId) {
            return response()->json([
                'success' => false,
                'message' => 'This item has not been added to inventory yet. Please add it to inventory first.',
            ], 422);
        }

        $inventoryItem = \App\Models\Inventory::find($inventoryId);
        if (!$inventoryItem) {
            return response()->json([
                'success' => false,
                'message' => 'Inventory record not found. It may have been deleted.',
            ], 404);
        }

        $inventoryItem->quantity = 0;
        $inventoryItem->reuse_quantity = 0;
        $inventoryItem->status = 'Out of Stock';
        $inventoryItem->save();

        // Save sold status and timestamp to metadata
        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }
        $metadata['sold']    = true;
        $metadata['sold_at'] = $this->denverNow()->toIso8601String();
        $metadata['updated_at'] = $metadata['sold_at'];
        $this->writeMetadata($folderPath, $metadata);

        $this->clearStatsCache();

        $updatedProduct = $this->productFromDirectory($folderPath);

        return response()->json([
            'success' => true,
            'message' => 'Item marked as sold. Inventory quantity set to 0.',
            'html' => view('admin.ebay.partials.product-card', ['product' => $updatedProduct])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /**
     * Delete the linked inventory record for this product folder.
     */
    public function destroyInventory(string $folder)
    {
        $folderPath = $this->basePath() . DIRECTORY_SEPARATOR . basename($folder);
        if (!File::isDirectory($folderPath)) {
            return response()->json(['success' => false, 'message' => 'Folder not found.'], 404);
        }

        $product = $this->productFromDirectory($folderPath);
        $inventoryId = $product['inventory_id'] ?? null;

        if (!$inventoryId) {
            return response()->json([
                'success' => false,
                'message' => 'No inventory record is linked to this product.',
            ], 422);
        }

        $inventoryItem = \App\Models\Inventory::find($inventoryId);
        if ($inventoryItem) {
            $inventoryItem->delete();
        }

        // Clear inventory_id from metadata so the card resets
        $metadataPath = $folderPath . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];
        if (File::isFile($metadataPath)) {
            $metadata = json_decode(File::get($metadataPath), true) ?: [];
        }
        unset($metadata['inventory_id']);
        $metadata['updated_at'] = $this->denverNow()->toIso8601String();
        $this->writeMetadata($folderPath, $metadata);

        $this->clearStatsCache();

        $updatedProduct = $this->productFromDirectory($folderPath);

        return response()->json([
            'success' => true,
            'message' => 'Inventory record deleted successfully.',
            'html' => view('admin.ebay.partials.product-card', ['product' => $updatedProduct])->render(),
            'stats' => $this->fastStats(),
        ]);
    }

    /* Helper Methods */

    private function basePath(): string
    {
        return public_path(self::BASE_DIR);
    }

    public static function getNextProductNo(): int
    {
        $base = public_path(self::BASE_DIR);
        $maxNo = 2000;
        if (File::isDirectory($base)) {
            foreach (File::directories($base) as $dir) {
                $mp = $dir . DIRECTORY_SEPARATOR . 'metadata.json';
                if (!File::isFile($mp)) continue;
                $d = json_decode(File::get($mp), true);
                if (!empty($d['product_no']) && is_numeric($d['product_no'])) {
                    $maxNo = max($maxNo, (int) $d['product_no']);
                }
            }
        }
        return $maxNo + 1;
    }

    private function writeMetadata(string $folderPath, array $metadata): void
    {
        File::put(
            $folderPath . DIRECTORY_SEPARATOR . 'metadata.json',
            json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
        $this->clearStatsCache();
    }

    private function safeEnsureDirectory(string $path): void
    {
        if (is_link($path) && !file_exists($path)) {
            @unlink($path);
        }

        if (!is_dir($path)) {
            @mkdir($path, 0755, true);
        }
    }

    private function productsFromDisk(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('ebay_products_disk_index', 60, function () {
            $basePath = $this->basePath();
            $this->safeEnsureDirectory($basePath);

            return collect(File::directories($basePath))
                ->map(fn ($directory) => $this->productFromDirectory($directory, false))
                ->filter()
                ->sortByDesc(fn ($product) => strtotime($product['created_at'] ?? '') ?: File::lastModified($product['path']))
                ->values()
                ->all();
        });
    }

    /**
     * Bulk-enrich a small slice (e.g. current page of 10 items) with client details in 1-4 queries total.
     */
    private function enrichProductsWithClients(array $products): array
    {
        if (empty($products)) {
            return $products;
        }

        $invIds = [];
        $barcodes = [];
        foreach ($products as $p) {
            $invId = $p['inventory_id'] ?? $p['product_no'] ?? null;
            if (is_numeric($invId)) {
                $invIds[] = (int) $invId;
            }
            $bc = trim((string) ($p['barcode'] ?? ''));
            if ($bc !== '') {
                $barcodes[] = $bc;
            }
        }

        $invMap = !empty($invIds)
            ? \App\Models\Inventory::select(['id', 'pallet_number', 'customer_email', 'customer_phone'])
                ->whereIn('id', array_values(array_unique($invIds)))
                ->get()
                ->keyBy('id')
            : collect();

        foreach ($invMap as $inv) {
            $pn = trim((string) ($inv->pallet_number ?? ''));
            if ($pn !== '') {
                $barcodes[] = $pn;
            }
        }

        $palletClientMap = [];
        if (!empty($barcodes)) {
            $pallets = \App\Models\Pallet::select(['id', 'barcode_number', 'client_id'])
                ->with('client:id,name,company,email,phone')
                ->whereIn('barcode_number', array_values(array_unique($barcodes)))
                ->get();
            foreach ($pallets as $pallet) {
                if ($pallet->client) {
                    $palletClientMap[$pallet->barcode_number] = $pallet->client;
                }
            }
        }

        $emails = $invMap->pluck('customer_email')->filter()->unique()->values()->all();
        $phones = $invMap->pluck('customer_phone')->filter()->unique()->values()->all();
        $emailClients = !empty($emails)
            ? \App\Models\Client::select(['id', 'name', 'company', 'email', 'phone'])->whereIn('email', $emails)->get()->keyBy('email')
            : collect();
        $phoneClients = !empty($phones)
            ? \App\Models\Client::select(['id', 'name', 'company', 'email', 'phone'])->whereIn('phone', $phones)->get()->keyBy('phone')
            : collect();

        foreach ($products as &$product) {
            $bc = trim((string) ($product['barcode'] ?? ''));
            $invId = $product['inventory_id'] ?? $product['product_no'] ?? null;
            $inv = is_numeric($invId) ? $invMap->get((int) $invId) : null;

            $client = ($bc !== '' && isset($palletClientMap[$bc])) ? $palletClientMap[$bc] : null;
            if (!$client && $inv && !empty($inv->pallet_number)) {
                $client = $palletClientMap[trim((string) $inv->pallet_number)] ?? null;
            }
            if (!$client && $inv && !empty($inv->customer_email)) {
                $client = $emailClients->get($inv->customer_email);
            }
            if (!$client && $inv && !empty($inv->customer_phone)) {
                $client = $phoneClients->get($inv->customer_phone);
            }

            if ($client) {
                $product['client_name'] = $client->name;
                $product['client_company'] = $client->company;
                $product['client_email'] = $client->email;
                $product['client_phone'] = $client->phone;
            }
        }
        unset($product);

        return $products;
    }

    /**
     * Lightweight list of refurb/e-commerce products for linking from other modules.
     * Returns product_no + pallet/barcode + display name only.
     */
    public function linkableProducts(): array
    {
        $products = $this->productsFromDisk();

        // Enrich category data from the linked inventory item when metadata lacks it
        $invIds = collect($products)
            ->flatMap(fn ($p) => [$p['product_no'] ?? null, $p['inventory_id'] ?? null])
            ->filter(fn ($v) => is_numeric($v))
            ->unique()
            ->values();
        $invMap = [];
        if ($invIds->isNotEmpty()) {
            $inventories = \App\Models\Inventory::whereIn('id', $invIds)->get()->keyBy('id');
            foreach ($inventories as $inv) {
                $invMap[(string) $inv->id] = $inv;
            }
        }

        // Client lookup by product barcode or the linked inventory item's pallet
        $barcodes = collect($products)
            ->pluck('barcode')
            ->merge(collect($invMap)->pluck('pallet_number'))
            ->filter()
            ->unique()
            ->values();
        $clientMap = [];
        if ($barcodes->isNotEmpty()) {
            $pallets = \App\Models\Pallet::with('client')->whereIn('barcode_number', $barcodes)->get();
            foreach ($pallets as $pallet) {
                $clientMap[$pallet->barcode_number] = $pallet->client;
            }
        }

        $clientByEmail = [];
        $clientByPhone = [];
        foreach ($invMap as $inv) {
            if (!empty($inv->customer_email) && !isset($clientByEmail[$inv->customer_email])) {
                $clientByEmail[$inv->customer_email] = true;
            }
            if (!empty($inv->customer_phone) && !isset($clientByPhone[$inv->customer_phone])) {
                $clientByPhone[$inv->customer_phone] = true;
            }
        }
        $emailClients = \App\Models\Client::whereIn('email', array_keys($clientByEmail))->get()->keyBy('email');
        $phoneClients = \App\Models\Client::whereIn('phone', array_keys($clientByPhone))->get()->keyBy('phone');

        return collect($products)
            ->map(function ($product) use ($clientMap, $invMap, $emailClients, $phoneClients) {
                $inv = $invMap[(string) ($product['product_no'] ?? '')]
                    ?? $invMap[(string) ($product['inventory_id'] ?? '')]
                    ?? null;

                $client = $clientMap[$product['barcode'] ?? ''] ?? null;
                if (!$client && $inv && !empty($inv->pallet_number)) {
                    $client = $clientMap[$inv->pallet_number] ?? null;
                }
                if (!$client && $inv && !empty($inv->customer_email)) {
                    $client = $emailClients[$inv->customer_email] ?? null;
                }
                if (!$client && $inv && !empty($inv->customer_phone)) {
                    $client = $phoneClients[$inv->customer_phone] ?? null;
                }

                $categoryId = $product['category_id'] ?? ($inv->category_id ?? null);
                $subCategoryId = $product['sub_category_id'] ?? ($inv->sub_category_id ?? null);
                $subSubCategoryId = $product['sub_sub_category_id'] ?? ($inv->sub_sub_category_id ?? null);

                return [
                    'product_no' => $product['product_no'] ?? '',
                    'barcode' => $product['barcode'] ?? '',
                    'folder_name' => $product['folder_name'] ?? ($product['product_name'] ?? ''),
                    'category' => $product['category'] ?? ($inv->category ?? ''),
                    'sub_category' => $product['sub_category'] ?? ($inv->sub_category ?? ''),
                    'sub_sub_category' => $product['sub_sub_category'] ?? ($inv->sub_sub_category ?? ''),
                    'category_id' => $categoryId,
                    'sub_category_id' => $subCategoryId,
                    'sub_sub_category_id' => $subSubCategoryId,
                    'client_name' => $client?->name,
                    'client_company' => $client?->company,
                    'client_email' => $client?->email,
                    'client_phone' => $client?->phone,
                    'serial_number' => ($inv->serial_number ?? null) ?: ($product['serial_number'] ?? ''),
                    'location' => ($inv->put_away_location ?? null) ?: ($product['location'] ?? ''),
                    'parcel_length' => $product['parcel_length'] ?? '',
                    'parcel_width' => $product['parcel_width'] ?? '',
                    'parcel_height' => $product['parcel_height'] ?? '',
                    'parcel_weight' => $product['parcel_weight'] ?? '',
                    'ebay_link' => ($inv->ebay_link ?? null) ?: ($product['ebay_link'] ?? ''),
                    'website_link' => ($inv->website_link ?? null) ?: ($product['website_link'] ?? ''),
                    'social_media_1' => ($inv->social_media_1 ?? null) ?: ($product['social_media_1'] ?? ''),
                    'social_media_2' => ($inv->social_media_2 ?? null) ?: ($product['social_media_2'] ?? ''),
                    'social_media_3' => ($inv->social_media_3 ?? null) ?: ($product['social_media_3'] ?? ''),
                ];
            })
            ->values()
            ->all();
    }

    private function productFromDirectory(string $directory, bool $resolveClient = true): ?array
    {
        if (!File::isDirectory($directory)) return null;

        $folder = basename($directory);
        $metadataPath = $directory . DIRECTORY_SEPARATOR . 'metadata.json';
        $metadata = [];

        if (File::isFile($metadataPath)) {
            $decoded = json_decode(File::get($metadataPath), true);
            $metadata = is_array($decoded) ? $decoded : [];
        }

        // Rescan files to ensure consistency (Only if metadata is missing to speed up)
        $images = collect($metadata['images'] ?? [])
            ->filter(fn ($image) => is_array($image) && isset($image['filename']))
            ->map(fn ($image) => [
                'filename' => basename($image['filename']),
                'original_name' => $image['original_name'] ?? basename($image['filename']),
                'size' => $image['size'] ?? null,
                'uploaded_at' => $image['uploaded_at'] ?? null,
            ])
            ->values();

        // Only scan disk if there are no images in metadata, to avoid performance issues
        if (empty($metadata)) {
            $knownImages = $images->pluck('filename')->all();

            foreach (File::files($directory) as $file) {
                $extension = strtolower($file->getExtension());
                if (!in_array($extension, self::IMAGE_EXTENSIONS, true)) continue;
                if (in_array($file->getFilename(), $knownImages, true)) continue;

                $images->push([
                    'filename' => $file->getFilename(),
                    'original_name' => $file->getFilename(),
                    'size' => $file->getSize(),
                    'uploaded_at' => date('c', $file->getMTime()),
                ]);
            }
        }

        $createdAt = $metadata['created_at'] ?? date('c', File::lastModified($directory));
        $updatedAt = $metadata['updated_at'] ?? $createdAt;

        $displayName = $metadata['folder_name'] ?? Str::headline(str_replace(['_', '-'], ' ', $folder));

        $productNo = $metadata['product_no'] ?? null;
        if (!$productNo) {
            if (!empty($metadata['inventory_id'])) {
                $productNo = (string) $metadata['inventory_id'];
            } elseif (!empty($metadata['website_link']) && preg_match('/\/product\/(\d+)/', $metadata['website_link'], $matches)) {
                $productNo = (string) $matches[1];
            } else {
                $productNo = (string) self::getNextProductNo();
                $metadata['product_no'] = $productNo;
                $this->writeMetadata($directory, $metadata);
            }
        }

        $client = $resolveClient
            ? $this->resolveClientForProduct($metadata, $productNo)
            : ['client_name' => null, 'client_company' => null, 'client_email' => null, 'client_phone' => null];

        return [
            'folder' => $folder,
            'barcode' => $metadata['barcode'] ?? '',
            'product_no' => $productNo,
            'client_name' => $client['client_name'],
            'client_company' => $client['client_company'],
            'client_email' => $client['client_email'],
            'client_phone' => $client['client_phone'],
            'product_name' => $displayName,
            'folder_name' => $metadata['folder_name'] ?? $displayName,
            'condition' => $metadata['condition'] ?? 'New',
            'grade' => $metadata['grade'] ?? '',
            'folder_type' => $metadata['folder_type'] ?? 'Ebay',
            'location' => $metadata['location'] ?? '',
            'quantity' => (int) ($metadata['quantity'] ?? 1),
            'notes' => $metadata['notes'] ?? '',
            'marked' => $metadata['marked'] ?? false,
            'blinking' => (bool) ($metadata['blinking'] ?? false),
            'user' => $metadata['user'] ?? '',
            'serial_number' => $metadata['serial_number'] ?? '',
            'weight' => $metadata['weight'] ?? '',
            'parcel_length' => $metadata['parcel_length'] ?? '',
            'parcel_width' => $metadata['parcel_width'] ?? '',
            'parcel_height' => $metadata['parcel_height'] ?? '',
            'parcel_weight' => $metadata['parcel_weight'] ?? '',
            'value' => $metadata['value'] ?? $metadata['estimated_value'] ?? '',
            'estimated_value' => $metadata['value'] ?? $metadata['estimated_value'] ?? '',
            'category' => $metadata['category'] ?? '',
            'sub_category' => $metadata['sub_category'] ?? '',
            'sub_sub_category' => $metadata['sub_sub_category'] ?? '',
            'ebay_link' => $metadata['ebay_link'] ?? '',
            'website_link' => $metadata['website_link'] ?? '',
            'social_media_1' => $metadata['social_media_1'] ?? '',
            'social_media_2' => $metadata['social_media_2'] ?? '',
            'social_media_3' => $metadata['social_media_3'] ?? '',
            'images' => $images->all(),
            'inventory_id' => $metadata['inventory_id'] ?? null,
            'status' => $metadata['status'] ?? 'Received', // Default to 'Received' if not set
            'sold'         => (bool) ($metadata['sold'] ?? false),
            'sold_at'      => $metadata['sold_at'] ?? null,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'created_at_denver' => $this->formatDenverTimestamp($createdAt),
            'updated_at_denver' => $this->formatDenverTimestamp($updatedAt),
            'path' => $directory,
        ];
    }

    private function resolveCategoryName($val): string
    {
        if (empty($val)) return '';
        $val = trim((string) $val);
        if (is_numeric($val)) {
            $cat = Category::find($val);
            return $cat ? $cat->name : $val;
        }
        return $val;
    }

    /**
     * Resolve the client linked to a product (by its barcode, the linked
     * inventory item's pallet, or the inventory customer email/phone).
     * Results are cached per request to avoid repeated queries in list views.
     */
    private function resolveClientForProduct(array $metadata, ?string $productNo): array
    {
        static $palletClientCache = [];
        static $invCache = [];
        static $emailClientCache = [];
        static $phoneClientCache = [];

        $empty = ['client_name' => null, 'client_company' => null, 'client_email' => null, 'client_phone' => null];

        $barcode = trim((string) ($metadata['barcode'] ?? ''));
        $invId = $metadata['inventory_id'] ?? $productNo;
        $inv = null;
        if (is_numeric($invId)) {
            $key = (string) $invId;
            if (!array_key_exists($key, $invCache)) {
                $invCache[$key] = \App\Models\Inventory::find($invId);
            }
            $inv = $invCache[$key];
        }

        $client = null;
        if ($barcode !== '') {
            if (!array_key_exists($barcode, $palletClientCache)) {
                $pallet = \App\Models\Pallet::with('client')->where('barcode_number', $barcode)->first();
                $palletClientCache[$barcode] = $pallet?->client;
            }
            $client = $palletClientCache[$barcode];
        }
        if (!$client && $inv && !empty($inv->pallet_number)) {
            $pn = (string) $inv->pallet_number;
            if (!array_key_exists($pn, $palletClientCache)) {
                $pallet = \App\Models\Pallet::with('client')->where('barcode_number', $pn)->first();
                $palletClientCache[$pn] = $pallet?->client;
            }
            $client = $palletClientCache[$pn];
        }
        if (!$client && $inv && !empty($inv->customer_email)) {
            $email = (string) $inv->customer_email;
            if (!array_key_exists($email, $emailClientCache)) {
                $emailClientCache[$email] = \App\Models\Client::where('email', $email)->first();
            }
            $client = $emailClientCache[$email];
        }
        if (!$client && $inv && !empty($inv->customer_phone)) {
            $phone = (string) $inv->customer_phone;
            if (!array_key_exists($phone, $phoneClientCache)) {
                $phoneClientCache[$phone] = \App\Models\Client::where('phone', $phone)->first();
            }
            $client = $phoneClientCache[$phone];
        }

        if (!$client) {
            return $empty;
        }

        return [
            'client_name' => $client->name,
            'client_company' => $client->company,
            'client_email' => $client->email,
            'client_phone' => $client->phone,
        ];
    }

    private function statsForProducts(array $products): array
    {
        return [
            'folders'  => count($products),
            'images'   => collect($products)->sum(fn ($product) => count($product['images'])),
            'quantity' => collect($products)->sum(fn ($product) => (int) $product['quantity']),
            'marked'   => collect($products)->filter(fn ($p) => $p['marked'] === true || in_array($p['marked'], ['ebay', 'denver', 'both', 'abid', 'moses'], true))->count(),
            'sold'     => collect($products)->filter(fn ($p) => $p['sold'] === true)->count(),
        ];
    }

    public function getSummaryStats(): array
    {
        return $this->fastStats();
    }

    private function fastStats(): array
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('ebay_products_stats', function () {
            $basePath = $this->basePath();
            if (!File::isDirectory($basePath)) {
                return ['folders' => 0, 'images' => 0, 'quantity' => 0, 'marked' => 0, 'sold' => 0];
            }

            $folders = 0;
            $images = 0;
            $quantity = 0;
            $marked = 0;
            $sold = 0;

            foreach (File::directories($basePath) as $directory) {
                $folders++;
                $metadataPath = $directory . DIRECTORY_SEPARATOR . 'metadata.json';
                if (File::isFile($metadataPath)) {
                    $decoded = json_decode(File::get($metadataPath), true);
                    if (is_array($decoded)) {
                        $images += count($decoded['images'] ?? []);
                        $quantity += (int) ($decoded['quantity'] ?? 1);
                        $markedVal = $decoded['marked'] ?? false;
                        if ($markedVal === true || in_array($markedVal, ['ebay', 'denver', 'both', 'abid', 'moses'], true)) {
                            $marked++;
                        }
                        if (!empty($decoded['sold'])) {
                            $sold++;
                        }
                    }
                } else {
                    $images += count(File::files($directory));
                    $quantity += 1;
                }
            }

            return [
                'folders'  => $folders,
                'images'   => $images,
                'quantity' => $quantity,
                'marked'   => $marked,
                'sold'     => $sold,
            ];
        });
    }

    private function clearStatsCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('ebay_products_stats');
        \Illuminate\Support\Facades\Cache::forget('ebay_products_disk_index');
    }

    private function denverNow(): CarbonImmutable
    {
        return CarbonImmutable::now(self::DENVER_TIMEZONE);
    }

    private function formatDenverTimestamp(?string $timestamp): string
    {
        if (!$timestamp) return '-';
        try {
            return CarbonImmutable::parse($timestamp)
                ->setTimezone(self::DENVER_TIMEZONE)
                ->format('M j, Y g:i A T');
        } catch (\Throwable) {
            return '-';
        }
    }
}
