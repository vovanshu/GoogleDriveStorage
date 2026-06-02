'use strict';

(function ($) {

    $(document).ready(function() {


        const basePath = window.location.pathname.replace(/\/admin\/.*/, '/');
        const uploadUrl = basePath + 'admin/google-drive-storage/upload';

        // May avoid crash on big upload and small user computer.
        const maxSizeThumbnail = 15000000;
        const maxTotalSizeThumbnails = 500000000;
        const maxCountThumbnails = 200;

        // Manage the resource form and the bulk upload form.
        const isGDSUploadForm = $('#gds-upload').length === 1;
        const gdsUpload = isGDSUploadForm
            ? $('#gds-upload').find('.media-gds-upload')
            : $($('#media-template-gds_upload').data('template')).find('.media-gds-upload');



        if (isBulkUploadForm) {
            initFlow();
        } else {
            $('#media-selector').on('click', 'button[type=button][data-media-type=gds-media]', initFlow);
        }

    });

})(jQuery);
