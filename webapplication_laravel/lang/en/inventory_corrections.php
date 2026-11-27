<?php

return [
    'download' => 'Download Incorrect Products',
    'close' => 'Close',
    'total_incorrect' => 'Total incorrect products in this branch',
    'help' => 'Download products marked Not Correct in this branch, including products that have not been checked. Each Excel file includes Product ID and current product details.',
    'batch_size' => 'Products per batch',
    'columns' => 'Columns to include',
    'columns_help' => 'Select the columns employees need to edit. Product ID is always included. Fields omitted from the file keep their current values on upload. Stock Status defaults to Correct; an owner upload applies this status.',
    'required' => 'Required',
    'batch_help' => 'Choose 1–1,000 products per Excel file. The last batch may contain fewer products.',
    'batch_preview' => ':total products — batches: :batches.',
    'instructions' => 'Extract the ZIP and give each employee an Excel file. Keep Product ID unchanged, review and edit the details, then upload each Excel using Update existing products in this branch. Quantity is the final stock count. Include Stock Status to mark products Correct on owner upload. Leave it blank or omit it to keep the existing status.',
    'upload' => 'Upload corrected Excel',
    'download_zip' => 'Download batches (ZIP)',
    'no_products' => 'There are no incorrect products to download in this branch.',
];
