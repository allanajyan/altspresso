=== Altspresso - Media SEO Assistant ===
Contributors: allanajyan
Tags: alt text, image seo, media library, accessibility, ai
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 0.8.0
Donate link: https://buymeacoffee.com/thegeeklygal
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically generate image alt text, titles and descriptions with custom templates or a little AI magic.

== Description ==
Hi! I am a WordPress girlie, SEO enthusiast, and professional coffee consumer. Somewhere between uploading images and typing alt text for the nth time, I decided I was simply not paying for another premium plugin to do this one thing.

So naturally, instead of spending five minutes typing alt text, I went on an entire side quest and made a plugin. Very on brand for me.

Altspresso - Media SEO Assistant takes some of that repetitive image metadata work off your plate. No plugin subscription. No mandatory AI. Just a little more time for coffee (or the other seventeen tabs you have open).

Pick your brew:

* Custom Brew: No AI, no API key, no external requests. Use descriptive filenames and your own templates. Please do not expect IMG_1234.jpg to magically turn into a meaningful description.
* AI-assisted Brew: Let AI analyze your images using your own API key for Gemini, OpenRouter, Groq, OpenAI, Claude, Grok or Mistral AI. Free options may have limits; paid usage is billed by the chosen provider.

What is in the cup?

* Automatic template generation on upload by default, with no setup required.
* Optional AI assistance, disabled by default.
* Custom templates for alt text, title and description.
* Manual generation from attachment details and local bulk generation in list view.
* Coffee-inspired onboarding, settings and how-to guide.

Generated text needs human review, particularly for accessibility and decorative images. Custom mode does not recognize image content. Local image file renaming keeps old files available to preserve existing links, using additional disk space. Offloaded media and images with edit backups are not supported.

Did I save you a tiny bit of sanity? If you feel like supporting my habit of turning minor inconveniences into side projects, you can [buy me a coffee](https://buymeacoffee.com/thegeeklygal). No pressure! Donations are optional and do not unlock or restrict any features.

== Image Optimization ==
Enable Image Optimization in Altspresso Settings to convert eligible new JPEG and PNG uploads to WebP on your own server. Choose 50-100% quality (85% default). Conversion is off by default and runs independently of AI and metadata automation. Existing media is unchanged. Animated PNG and other formats are skipped. The converter retains originals by default, using additional disk space; retained copies are not automatically deleted with attachments. If you disable retention, original new uploads are removed only after a smaller valid WebP is produced. Conversion may remove embedded metadata or change color profiles. Back up important images. Conversion requires WebP support and is limited to 25 MB and 24 megapixels per image. Unsupported, larger or failed outputs fall back to the original upload.

== Bulk Optimization ==
Bulk Optimization converts eligible existing local JPEG and PNG attachments and their registered thumbnails to WebP one at a time. Open Altspresso > Bulk Optimization for the built-in guide, filters, quality control, progress and Restore Original action. Existing attachment IDs and SEO text are preserved. Original files and thumbnails are always retained; older embedded URLs still serve the old format. Restoration is available only when attachment paths and metadata have not changed since conversion. Restoring also retains WebP files to protect newer URLs. This reduces primary image file size, not disk usage. Scaled or edited images, offloaded files, animated PNG, unsupported formats, and conversions where any output is not smaller are skipped. Back up and test on staging first. Limits: 25 MB and 24 megapixels per primary image. No external conversion requests.

== Installation ==
1. Upload the plugin ZIP in Plugins > Add New > Upload Plugin.
2. Activate Altspresso - Media SEO Assistant.
3. Custom mode works immediately. Open Altspresso > Settings to customize templates or enable optional AI.
4. If using AI, choose a provider, save its API key and vision model, then test the saved connection. Otherwise, use descriptive filenames before uploading.
5. Review Settings, then upload images or use the Media Library controls.

== External services ==
When AI is enabled, the selected provider receives supported image data and metadata prompts for generation. The connection test sends a synthetic sample image and prompt instead of site media. Providers may charge for either operation. Keys are stored server-side in WordPress options, not encrypted at rest. Disabling AI prevents AI requests. Native list-view bulk generation remains local. Bulk Brewing sends images only if AI mode is selected.

* OpenAI: https://api.openai.com/v1/chat/completions: https://openai.com/policies/terms-of-use/: https://openai.com/policies/privacy-policy/
* Google Gemini: https://generativelanguage.googleapis.com/: https://ai.google.dev/gemini-api/terms: https://policies.google.com/privacy
* OpenRouter: https://openrouter.ai/api/v1/chat/completions: https://openrouter.ai/terms: https://openrouter.ai/privacy
* Groq: https://api.groq.com/openai/v1/chat/completions: https://groq.com/terms-of-use/: https://groq.com/privacy-policy/
* xAI: https://api.x.ai/v1/chat/completions: https://x.ai/legal/terms-of-service: https://x.ai/legal/privacy-policy
* Mistral: https://api.mistral.ai/v1/chat/completions: https://mistral.ai/terms/: https://mistral.ai/privacy-policy/
* Anthropic: https://api.anthropic.com/v1/messages: https://www.anthropic.com/legal/commercial-terms: https://www.anthropic.com/legal/privacy

== Frequently Asked Questions ==
= Do I need AI? =
Nope! Custom mode uses filename and title templates. Name files descriptively, e.g. coffee-mug-on-wooden-desk.jpg.
= Is AI free? =
The plugin has no subscription fee. Gemini, OpenRouter and Groq offer free options subject to limits and availability. Your chosen provider may charge for API usage.
= Can I rename uploaded files? =
Yes, for standard local image uploads. Open attachment details, select Rename media file and enter a descriptive name without the extension. Old copies remain on disk to protect existing URLs. Back up first; third-party compatibility is untested.
= Can AI be turned off? =
Absolutely. Change your mind anytime in Media SEO > Settings. Your saved key can also be removed.

== Changelog ==
= 0.8.0 =
* Added separate Bulk Optimization page with built-in guide, search, format filters, quality settings, sequential WebP conversion and restoration.
* Retains original files and thumbnails to protect existing URLs.
= 0.7.1 =
* Updated plugin author to The Geekly Gal and linked the author portfolio at https://projects.thegeeklygal.com/.
= 0.7.0 =
* Added opt-in local WebP conversion for new JPEG and PNG uploads, quality controls, original retention, compatibility checks and safe fallback.
* Added conversion status and file size comparison in attachment details.
= 0.6.7 =
* Updated plugin author branding to Promptuccino and linked the author to the official Altspresso page.
= 0.6.6 =
* Updated the plugin website link to https://promptuccino.com/altspresso/.
= 0.6.5 =
* Standardized capitalization of headings, labels and controls.
= 0.6.4 =
* Reordered settings, added switches, masked saved keys, trash control and colored connection feedback.
* Removed em dashes from plugin copy.
= 0.6.3 =
* Added Grok and Mistral vision API options and simplified AI settings heading.
= 0.6.2 =
* Added five selectable AI providers, independent keys and models, custom instructions, saved connection testing with a synthetic image, and HTTP-specific error messages.
= 0.6.1 =
* Added editable filenames and Rename Selected action to Bulk Brewing. Existing URLs remain available.
= 0.6.0 =
* Added Bulk Brewing with image search, missing-alt filter, per-page selection, custom or configured AI mode, sequential processing and progress feedback.
* Native list-view bulk action remains local.
= 0.5.7 =
* Shortened the inline custom mode instructions.
= 0.5.6 =
* Added expandable inline file renaming in the attachment panel without a separate page.
= 0.5.5 =
* Compact responsive header, white SVG coffee icon, shorter feedback.
= 0.5.4 =
* Fixed manual generation for stored empty alt text and filename-derived titles on scaled images. Skip manual generation for decorative images. Existing non-empty metadata remains protected.
= 0.5.3 =
* Enabled custom template generation without mandatory onboarding, added short mode-specific instructions in attachment details, and retained opt-in AI.
= 0.5.2 =
* Added inline AJAX metadata generation, compact controls above native fields where supported, and refreshed plugin description.
= 0.5.1 =
* Polished settings headings, moved custom templates above AI, separated settings into rounded cards and styled the support coffee icon white.
= 0.5.0 =
* Added local image renaming with registered thumbnails and original URL preservation. Live compatibility testing is pending.
= 0.4.3 =
* Rebranded as Altspresso, a Promptuccino product.
= 0.4.2 =
* Gave the onboarding, guide, settings, support messages and readme a little personality. No feature changes.
= 0.4.1 =
* Added optional Buy Me a Coffee support links to the overview, guide, plugin listing and readme.
= 0.4.0 =
* Added first-use mode selection and setup gate for automatic generation.
* Added coffee-inspired overview, settings and how-to guide.
* Added plugin action links and readme documentation.
= 0.3.0 =
* Added automatic AI generation using user-provided API keys.
= 0.2.0 =
* Added custom metadata templates and independent generation toggles.
= 0.1.0 =
* Initial prototype.
