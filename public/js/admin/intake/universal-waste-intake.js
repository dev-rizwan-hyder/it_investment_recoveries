/**
 * Universal Waste Intake Form Handler
 * Optimized for fast modal/form opening and form submission
 */

class UniversalWasteIntakeForm {
    constructor() {
        this.newPhotosFiles = [];
        this.selectedItem = null;
        this.init();
    }

    init() {
        // Lazy initialize only when forms are shown
        this.attachEventListeners();
    }

    attachEventListeners() {
        // Edit modal - quick form opening
        $(document).on('click', '[data-action="editItem"]', (e) => {
            e.preventDefault();
            const itemId = $(e.currentTarget).data('item-id');
            this.quickEditItem(itemId);
        });

        // Photo upload handler - lazy load
        $(document).on('change', '#waste-edit-photos', (e) => {
            this.newPhotosFiles = Array.from(e.target.files);
            this.updatePhotoPreview();
        });

        // Inventory modal quantity validation
        $(document).on('input', '#inv-quantity', () => {
            this.validateInventoryQuantity();
        });

        // Form submission handlers
        $(document).on('submit', '#waste-edit-form', (e) => {
            e.preventDefault();
            this.submitEditForm();
        });

        $(document).on('submit', '#waste-inventory-form', (e) => {
            e.preventDefault();
            this.submitInventoryForm();
        });

        // Quick status change without page reload
        $(document).on('change', 'select[data-action="updateStatus"]', (e) => {
            const itemId = $(e.currentTarget).data('item-id');
            const newStatus = $(e.currentTarget).val();
            this.updateStatusQuick(itemId, newStatus);
        });
    }

    /**
     * Fast edit item - navigate to edit page quickly
     */
    quickEditItem(itemId) {
        // Show loading indicator
        const $btn = $(`[data-action="editItem"][data-item-id="${itemId}"]`);
        const originalHTML = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> Opening...').prop('disabled', true);

        // Navigate after minimal delay to show feedback
        setTimeout(() => {
            window.location.href = `${baseUrl}/${itemId}/edit-page`;
        }, 100);
    }

    /**
     * Update photo preview without blocking
     */
    updatePhotoPreview() {
        if (this.newPhotosFiles.length === 0) return;

        const $previewContainer = $('#waste-photos-preview');
        if ($previewContainer.length === 0) return;

        // Clear previous previews
        $previewContainer.html('');

        // Use requestAnimationFrame for smooth rendering
        requestAnimationFrame(() => {
            this.newPhotosFiles.forEach((file, index) => {
                const reader = new FileReader();

                reader.onload = (e) => {
                    const $preview = $(`
                        <div class="relative group">
                            <img src="${e.target.result}" alt="Preview ${index + 1}" class="w-full h-24 object-cover rounded-lg">
                            <button type="button" data-remove-photo="${index}" class="absolute top-1 right-1 bg-red-500 text-white p-1 rounded opacity-0 group-hover:opacity-100 transition-opacity">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                    `);

                    $previewContainer.append($preview);
                };

                reader.readAsDataURL(file);
            });
        });

        // Handle photo removal
        $(document).on('click', '[data-remove-photo]', (e) => {
            e.preventDefault();
            const index = parseInt($(e.currentTarget).data('remove-photo'));
            this.newPhotosFiles.splice(index, 1);
            this.updatePhotoPreview();
        });
    }

    /**
     * Quick status update without page reload
     */
    updateStatusQuick(itemId, newStatus) {
        const $select = $(`select[data-action="updateStatus"][data-item-id="${itemId}"]`);
        const originalStatus = $select.data('original-status') || $select.val();

        $.ajax({
            url: `${baseUrl}/${itemId}/status`,
            type: 'POST',
            data: { status: newStatus, _token: csrfToken },
            headers: { 'X-CSRF-TOKEN': csrfToken },
            timeout: 5000, // 5 second timeout
            success: (response) => {
                $select.data('original-status', newStatus);
                this.showNotification('Status updated successfully', 'success');
            },
            error: (err) => {
                // Revert on error
                $select.val(originalStatus);
                const message = err.responseJSON?.message || 'Failed to update status';
                this.showNotification(message, 'error');
            }
        });
    }

    /**
     * Validate inventory quantity
     */
    validateInventoryQuantity() {
        const $input = $('#inv-quantity');
        const $error = $('#inv-quantity-error');
        const availableQty = parseInt($input.data('available')) || 0;
        const selectedQty = parseInt($input.val()) || 0;

        if (!$error.length) return;

        if (selectedQty <= 0) {
            $error.text('Please enter a valid quantity').show();
        } else if (selectedQty > availableQty) {
            $error.text(`Not enough items. Only ${availableQty} available`).show();
        } else {
            $error.hide();
        }
    }

    /**
     * Submit edit form efficiently
     */
    submitEditForm() {
        const $form = $('#waste-edit-form');
        const $submitBtn = $form.find('[type="submit"]');

        // Validate form before submission
        if (!this.validateEditForm()) {
            return;
        }

        // Show loading state
        const originalText = $submitBtn.text();
        $submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

        // Submit form
        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: new FormData($form[0]),
            processData: false,
            contentType: false,
            timeout: 15000,
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: (response) => {
                this.showNotification(response.message || 'Items updated successfully', 'success');
                setTimeout(() => {
                    window.location.href = baseUrl;
                }, 1000);
            },
            error: (err) => {
                $submitBtn.text(originalText).prop('disabled', false);
                const message = err.responseJSON?.message || 'Failed to update items';
                this.showNotification(message, 'error');
            }
        });
    }

    /**
     * Submit inventory form
     */
    submitInventoryForm() {
        const $form = $('#waste-inventory-form');
        const $submitBtn = $form.find('[type="submit"]');

        if (!this.validateInventoryQuantity()) {
            return;
        }

        const originalText = $submitBtn.text();
        $submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Processing...').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            timeout: 15000,
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: (response) => {
                this.showNotification(response.message || 'Item added to inventory', 'success');
                $form[0].reset();
                this.newPhotosFiles = [];
                setTimeout(() => {
                    window.location.href = baseUrl;
                }, 1000);
            },
            error: (err) => {
                $submitBtn.text(originalText).prop('disabled', false);
                const message = err.responseJSON?.message || 'Failed to add to inventory';
                this.showNotification(message, 'error');
            }
        });
    }

    /**
     * Validate edit form fields
     */
    validateEditForm() {
        let isValid = true;
        const $form = $('#waste-edit-form');

        $form.find('[required]').each((_, field) => {
            const $field = $(field);
            if (!$field.val() || $field.val().trim() === '') {
                $field.addClass('border-red-500');
                isValid = false;
            } else {
                $field.removeClass('border-red-500');
            }
        });

        return isValid;
    }

    /**
     * Show notification
     */
    showNotification(message, type = 'info') {
        const bgColor = type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' :
                       type === 'error' ? 'bg-red-50 border-red-200 text-red-700' :
                       'bg-blue-50 border-blue-200 text-blue-700';

        const icon = type === 'success' ? 'fa-check-circle' :
                    type === 'error' ? 'fa-exclamation-triangle' :
                    'fa-info-circle';

        const $notification = $(`
            <div class="fixed top-4 right-4 p-4 rounded-xl border ${bgColor} font-bold text-sm flex items-center gap-2 shadow-lg z-50">
                <i class="fas ${icon}"></i>
                <span>${message}</span>
            </div>
        `);

        $('body').append($notification);

        setTimeout(() => {
            $notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }
}

// Initialize when DOM is ready
$(document).ready(function() {
    if (typeof baseUrl !== 'undefined' && typeof csrfToken !== 'undefined') {
        window.wasteIntakeForm = new UniversalWasteIntakeForm();
    }
});
