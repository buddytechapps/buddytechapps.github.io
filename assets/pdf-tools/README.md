# BuddyTech browser PDF tools

The six static tools use locally served pdf-lib 1.17.1 and fflate 0.8.2. No runtime CDN, server PDF endpoint, analytics script, file upload or account. The upstream MIT licenses are included in vendor/. The packages were obtained from npm, preserving the distributed UMD JavaScript and license files.

- Merge: at least two PDFs; reorder files with up/down.
- Split: one PDF, integer pages per output, downloads ZIP of individual PDFs.
- Extract: page ranges in requested order.
- Delete: remove ranges, preserving the remaining order.
- Compress: rewrite PDF object structures and optionally optimise compatible 8-bit RGB JPEG image streams; return original if there is no reduction. Other image formats are not re-encoded.
- Image to PDF: JPG/JPEG, PNG, WebP and BMP; one image per page in selected order; A4, US Letter or fit to image; auto-orientation, high-quality JPEG encoding or lossless PNG embedding, transparency where supported, first frame of animated images, 25 megapixels per image, 100 megapixels total, 150 MiB encoded working limit.
- Limits: 75 MiB, 500 pages combined, 20 files, 200 split outputs. Encrypted inputs unsupported; interactive features, annotations, bookmarks, accessibility tags and digital signatures may not survive page-copy operations.
- CSP restricts scripts/styles to same-origin, prevents network connections and form uploads on the tool pages.

## Local test
From repository root, install Python dependencies `playwright pypdf reportlab pillow`, install a Playwright Chromium browser (`python -m playwright install chromium`) and run `python tests/test_pdf_tools.py`. To use a locally installed Chromium, set CHROMIUM_EXECUTABLE to its path. The test uses synthetic PDFs with distinguishable text, checks output page order, ZIP content, invalid files, page range checks, mobile overflow, external requests and JS errors.

The tests are not a claim of compatibility with all PDFs or all browsers. Keep source files and check exported outputs.
