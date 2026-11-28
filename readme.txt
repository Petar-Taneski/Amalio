=== Amalio ===
Contributors: amalasolutions
Tags: chatbot, ai, gemini, multilingual, customer-support
Requires at least: 6.0
Tested up to: 6.7
Stable tag: 1.1.6
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered chatbot trained on your site content. Guides visitors, answers questions, and supports multiple languages.

== Description ==

AI Chat Assistant is a lightweight chatbot plugin that learns from your website content and helps visitors find what they need. It reads your pages, posts, and navigation structure to provide accurate, contextual answers.

**Key Features:**

* Trained on your actual site content — no manual FAQ setup
* Site navigation guidance — tells users exactly where to find things
* Multilingual support — works with TranslatePress, WPML, and Polylang
* Streaming responses for a natural chat experience
* Configurable rate limits per visitor
* BYOK (Bring Your Own Key) — uses your own Gemini API key
* Mobile responsive floating chat widget
* Customizable colors and position

== Installation ==

1. In WordPress, go to Plugins → Add New → Upload Plugin and select the Amalio ZIP file.
2. If WordPress detects an existing Amalio installation, choose Replace current with uploaded. Do not delete the existing plugin first, as deletion removes its saved settings and conversation data.
3. Activate the plugin through the Plugins screen if it is not already active.
4. Go to Amalio and enter your Gemini API key.
5. The chat widget appears on every public page automatically.

== Frequently Asked Questions ==

= Where do I get a Gemini API key? =

Visit [Google AI Studio](https://aistudio.google.com/apikey) to create a free API key.

= Does this plugin store conversation data? =

Yes, conversations are stored in your WordPress database for the session duration you configure. Data is never sent to third parties beyond the LLM API.

= Which languages are supported? =

The chatbot can respond in any language supported by Google Gemini, including Macedonian, Albanian, Serbian, Turkish, and 80+ others.

== Changelog ==

= 1.1.6 =
* Reorganized colour settings into paired Bubble and Text controls for visitor and bot messages.
* Added colour controls for header text/icons, launcher icons, and the Send icon.

= 1.1.5 =
* Corrected the visual alignment of the custom launcher artwork and Send icon.

= 1.1.4 =
* Added separate colour controls for the launcher bubble and Send button.
* Prevented theme CSS from adding backgrounds behind header control icons.

= 1.1.3 =
* Made Bubble & Button Color override theme button styling reliably.
* Crops transparent margins from custom launcher icons so the visible artwork fills the bubble.
* Replaced the Send label with an accessible icon button and increased desktop chat dimensions.

= 1.1.2 =
* Simplified the header controls to standalone New Chat and Close icons.

= 1.1.1 =
* Restored visible New Chat and Close controls on themes that override SVG styles.
* Fixed translated Send labels overflowing the input row.
* Enlarged custom launcher images within the floating chat button.

= 1.1.0 =
* Added page-language interface translations.
* Improved chat controls, launcher icon sizing, and mobile input styling.
* Added direct REST API fallback for installations without REST URL rewrites.
* Indexes Pages and Posts by default, with selectable additional content types.
* Retrieves compatible Gemini text models from the saved API key.

= 1.0.0 =
* Initial release
