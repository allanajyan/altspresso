# ☕ Altspresso

**Your little WordPress media SEO assistant.**  
*Less typing. More sipping.*

A free, open-source plugin by [The Geekly Gal](https://projects.thegeeklygal.com/). [Official plugin website](https://promptuccino.com/altspresso/).

## So... why does this exist?

Hi! I'm a WordPress girlie who does SEO and drinks questionable amounts of coffee. I got tired of typing alt text for every. single. image. And I wasn't about to pay for another premium plugin just to automate it.

So naturally, I made an entire plugin instead. Very on brand.

## What's in the cup?

- Automatically generate image alt text, titles and descriptions on upload.
- Choose optional AI assistance or your own filename-based templates.
- Generate metadata inline from attachment details without leaving the Media Library.
- Fill missing metadata in bulk using local templates.
- Change your settings anytime, because changing your mind is allowed here.

## Pick your brew

| | Custom Brew | AI-assisted Brew |
|---|---|---|
| API key | Not needed | Your own provider API key |
| How it works | Descriptive filenames and templates | AI analyzes supported images |
| Cost | Free | Plugin is free; API usage may cost money |
| External AI requests | None | Images are sent to the selected provider |

### Custom Brew

Name your images properly before uploading. For example, `coffee-mug-on-wooden-desk.jpg` can become `Coffee mug on wooden desk`.

`IMG_1234.jpg` is not a description, bestie. This mode cannot see your images.

### AI-assisted Brew

Choose Gemini, OpenRouter, Groq, OpenAI, Claude, Grok or Mistral AI in Settings. Save your own API key and vision model, enable AI, then click **Test saved connection**. The test sends a synthetic sample image, not a Media Library image. Gemini, OpenRouter and Groq have free options subject to quotas and availability. No automatic switching between providers.

## How to install

1. [Download Altspresso v0.8.0 ZIP](https://github.com/allanajyan/altspresso/archive/refs/heads/download-v0.6.7.zip) (development preview).
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate Altspresso.
4. Custom mode is ready immediately. Open **Altspresso → Settings** if you want to customize templates or enable AI.
5. Review **Settings**, then upload an image. Check the generated metadata before publishing.

**Requirements:** WordPress 6.0+ and PHP 7.4+ (declared minimums; live compatibility testing is still pending).

## Rename an image

Open an image in the Media Library, expand **Rename File** in the Altspresso panel, enter a descriptive filename without its extension, and select Save. Altspresso copies the image and its registered sizes to new names, updates the attachment metadata, and keeps the old files available for existing links. Back up first; test on staging. Third-party media integrations have not been verified.

## Bulk Brewing

Open **Altspresso → Bulk Brewing**, search or filter images with missing alt text, select up to 30 images on the current page, choose Custom or configured AI mode, and click Generate Selected. Keep the page open while processing. You can stop after the current image. Existing non-empty metadata and custom titles are preserved; skip decorative images. AI requests may incur charges.

### Rename Selected files

Edit filenames directly in the Bulk Brewing table, select the changed images, then click **Rename Selected**. Extensions are preserved. Existing URLs remain available because old files are retained, using additional disk space. Test on staging first.

## A few things to know

- AI is optional and disabled by default. Custom template generation works immediately, including automatic generation on upload unless disabled. AI requires opt-in and your own API key.
- Generated alt text needs human review. Clicking Generate fills empty alt text, including stored empty fields; skip decorative images. WordPress's -scaled filename suffix is ignored for template generation.
- Custom mode does not recognize image content.
- AI mode sends supported image data and a prompt to the selected provider. API keys are stored server-side in WordPress options, not encrypted at rest.
- Bulk Brewing supports custom templates or opt-in AI, one image at a time. The native Media Library list bulk action remains local.
- Rename local image files from attachment details. Old files remain on disk to preserve existing URLs; this uses extra storage. Offloaded media and edited-image backups are not supported.
- Current version: **0.7.1: development preview**, not yet a tested production release.

See [readme.txt](readme.txt) for detailed documentation, external service disclosures and changelog. See the external services section of readme.txt for provider-specific terms and privacy information.

## Something went sideways?

[Report a bug or suggest a feature](https://github.com/allanajyan/altspresso/issues). Please don't include API keys, private images or other sensitive information.

## The very optional coffee fund

Did I save you a tiny bit of sanity? If you'd like to support my questionable habit of turning minor inconveniences into side projects, [buy me a coffee](https://buymeacoffee.com/thegeeklygal).

No pressure. No locked features. No plugin subscription.

## License

GPL v2 or later, as declared by the plugin. See [LICENSE](LICENSE).

Made with caffeine, curiosity and too many open tabs. By The Geekly Gal.

## Image Optimization

Enable Image Optimization in Altspresso Settings to convert eligible new JPEG and PNG uploads to WebP on your own server. Choose 50-100% quality (85% default). Conversion is off by default and runs independently of AI and metadata automation. Existing media is unchanged. Animated PNG and other formats are skipped. The converter retains originals by default, using additional disk space; retained copies are not automatically deleted with attachments. If you disable retention, original new uploads are removed only after a smaller valid WebP is produced. Conversion may remove embedded metadata or change color profiles. Back up important images. Conversion requires WebP support and is limited to 25 MB and 24 megapixels per image. Unsupported, larger or failed outputs fall back to the original upload.

## Bulk Optimization

Bulk Optimization converts eligible existing local JPEG and PNG attachments and their registered thumbnails to WebP one at a time. Open Altspresso > Bulk Optimization for the built-in guide, filters, quality control, progress and Restore Original action. Existing attachment IDs and SEO text are preserved. Original files and thumbnails are always retained; older embedded URLs still serve the old format. Restoration is available only when attachment paths and metadata have not changed since conversion. Restoring also retains WebP files to protect newer URLs. This reduces primary image file size, not disk usage. Scaled or edited images, offloaded files, animated PNG, unsupported formats, and conversions where any output is not smaller are skipped. Back up and test on staging first. Limits: 25 MB and 24 megapixels per primary image. No external conversion requests.
