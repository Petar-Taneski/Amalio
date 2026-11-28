# Amalio

> Built by Petar Taneski at [Amala Solutions](https://amalasolutions.com). Shared here as a portfolio copy with Amala's permission; the original lives in Amala's own repository.

Want to know what happens behind the chat bubble? Read [How Amalio works](HOW-IT-WORKS.md).

AI-powered WordPress chatbot that learns from your site content and guides visitors with intelligent, contextual responses.

---

## Features

### Core Functionality
- **Zero-configuration knowledge base**: automatically learns from published pages and posts
- **Intelligent site navigation**: provides clickable links to relevant pages based on visitor questions
- **Real-time streaming responses**: Server-Sent Events for instant, progressive answers
- **Multi-provider LLM support**: Google Gemini, OpenAI (GPT-4.1/4o), Anthropic (Claude)
- **Custom knowledge editor**: add information not present on the site
- **Page exclusion**: control which pages the bot can reference
- **Contact escalation**: auto-detects email and phone from site content

### Multilingual
- **Automatic language detection**: integrates with TranslatePress, WPML, Polylang
- **Manual language override**: set site language directly in settings
- **20+ supported languages**: including Macedonian, Albanian, English, Serbian, Turkish, and more
- **Auto-translation**: welcome messages, suggestions, and disclaimers translate to site language on re-index

### User Experience
- **Cross-tab session persistence**: chat history follows visitors across pages and browser tabs
- **Browser tab notifications**: flashing unread count when bot responds in background tab
- **Subtle audio notification**: optional sound on new bot messages
- **Mobile-optimized**: full-screen takeover on screens under 768px
- **Accessibility compliant**: 44×44px touch targets, focus-visible indicators, ARIA roles, keyboard navigation

### Customization
- **Widget positioning**: bottom-right, bottom-left, middle-right, middle-left
- **Custom branding**: upload custom icon via WordPress Media Library or choose from presets
- **Color controls**: header, bubble, bot message colors
- **Animation options**: slide, fade, or scale open animation with optional bubble pulse
- **Typography**: adjustable font size
- **Custom disclaimer**: add legal or informational text below chat input

### Security & Performance
- **Rate limiting**: configurable messages per hour per session
- **WordPress coding standards**: full sanitization, escaping, nonces, capability checks
- **Conversation history**: stored in custom database table
- **Transient caching**: reduces API calls and improves response time
- **Clean uninstall**: removes all tables, options, and transients on deletion

---

## Requirements

- **WordPress**: 5.8 or higher
- **PHP**: 8.0 or higher
- **API Key**: At least one of the following:
  - Google Gemini API key ([Get one here](https://aistudio.google.com/app/apikey))
  - OpenAI API key ([Get one here](https://platform.openai.com/api-keys))
  - Anthropic API key ([Get one here](https://console.anthropic.com/settings/keys))

---

## Installation

1. Download the plugin ZIP file from this repository
2. Log in to your WordPress admin dashboard
3. Navigate to **Plugins > Add New > Upload Plugin**
4. Choose the ZIP file and click **Install Now**
5. Click **Activate Plugin**
6. Go to **Amalio** in the WordPress admin menu
7. Enter your API key and configure settings
8. Click **Save & Re-index** to crawl your site content

---

## Configuration

### Settings Tab
- **LLM Provider**: Choose between Google Gemini, OpenAI, or Anthropic
- **API Key**: Enter your provider's API key
- **Model**: Select the specific model (e.g., gemini-2.5-flash, gpt-4.1-mini, claude-sonnet-4)
- **Site Language**: Auto-detected or manually set
- **Rate Limiting**: Set maximum messages per hour per session
- **Welcome Message**: Customize the bot's greeting
- **Suggested Questions**: Add up to 3 quick-start questions
- **Disclaimer Text**: Optional legal or informational text
- **Widget Customization**:
  - Position (bottom-right, bottom-left, middle-right, middle-left)
  - Custom title
  - Icon (presets or custom upload)
  - Bot avatar (presets or custom upload)
  - Header color, bubble color, bot message color
  - Open animation (slide, fade, scale)
  - Bubble pulse effect
  - Font size

### Knowledge Base Tab
- **Crawled Pages Table**: View all pages the bot has indexed
- **Page Exclusion**: Exclude specific pages from the knowledge base
- **Custom Knowledge Editor**: Add information not present on the site (e.g., business hours, policies)
- **External Links**: View auto-extracted links from page content

### Prompt Preview Tab
- **Live Preview**: See the exact prompt sent to the LLM
- **Token Count**: Monitor prompt size
- **Debugging**: Verify knowledge base content and structure

---

## Supported LLM Providers

| Provider | Models | API Key Location |
|----------|--------|-----------------|
| Google Gemini | gemini-2.5-flash, gemini-2.5-pro, gemini-2.0-flash | [Google AI Studio](https://aistudio.google.com/apikey) |
| OpenAI | gpt-4.1-mini, gpt-4.1, gpt-4o, gpt-4o-mini | [OpenAI Platform](https://platform.openai.com/api-keys) |
| Anthropic | claude-sonnet-4, claude-haiku-4, claude-3.5-sonnet | [Anthropic Console](https://console.anthropic.com/settings/keys) |

---

## Multilingual Support

### How Language Detection Works
1. **Plugin Integration**: Automatically detects language from TranslatePress, WPML, or Polylang
2. **Manual Override**: Set language directly in Settings tab if no plugin is detected
3. **Auto-Translation**: Welcome message, suggestions, and disclaimer are translated to the detected language when you click "Save & Re-index"

### Supported Languages
Macedonian, Albanian, English, Serbian, Turkish, Bulgarian, Greek, Romanian, Croatian, Bosnian, Slovenian, Montenegrin, Spanish, French, German, Italian, Portuguese, Dutch, Polish, Czech, Slovak, Hungarian, and more.

---

## How It Works

1. **Content Crawling**: On activation or re-index, the plugin crawls all published pages and posts
2. **Knowledge Extraction**: Extracts titles, URLs, content, and external links
3. **Prompt Building**: Constructs a structured prompt with site knowledge, navigation map, and custom knowledge
4. **LLM Streaming**: Sends user questions to the selected LLM provider via REST API
5. **Response Delivery**: Streams responses back to the widget using Server-Sent Events
6. **Session Persistence**: Stores conversation history in a custom database table, synced across browser tabs

---

## Customization

### Widget Appearance
- **Title**: Change the header text (default: "Amalio")
- **Icon**: Upload custom icon or choose from presets (chat bubble, robot, headset, etc.)
- **Bot Avatar**: Upload custom avatar or choose from presets
- **Colors**: Customize header, bubble, and bot message colors
- **Font Size**: Adjust text size (small, medium, large)

### Widget Behavior
- **Position**: Bottom-right, bottom-left, middle-right, middle-left
- **Open Animation**: Slide, fade, or scale
- **Bubble Pulse**: Enable/disable pulsing animation on chat bubble
- **Disclaimer**: Add custom text below the input field

### Advanced
- **Rate Limiting**: Prevent abuse by limiting messages per session
- **Page Exclusion**: Hide specific pages from the bot's knowledge
- **Custom Knowledge**: Add information not present on the site

---

## Auto-Updates

**Coming soon**: GitHub-based auto-updates via plugin-update-checker. Future releases will notify you directly in the WordPress admin dashboard.

---

## Development

### Local Setup
1. Clone this repository into `wp-content/plugins/`
2. Run `composer install` (if dependencies are added in the future)
3. Activate the plugin in WordPress
4. Enable `WP_DEBUG` and `WP_DEBUG_LOG` in `wp-config.php` for error logging

### Modifying the Widget
- **JavaScript**: Edit `public/js/chat-widget.js`
- **CSS**: Edit `public/css/chat-widget.css`
- **No build step required**: vanilla JavaScript and CSS

### Modifying the Admin Panel
- **JavaScript**: Edit `admin/js/admin.js`
- **CSS**: Edit `admin/css/admin.css`
- **PHP**: Edit files in `includes/admin/`

### Adding a New LLM Provider
1. Create a new class in `includes/llm/` implementing `Provider_Interface`
2. Add the provider to `Provider_Factory::create()`
3. Update the admin settings dropdown

---

## File Structure

```
wp-chatbot-plugin/
├── wp-chatbot-plugin.php          # Main plugin file (header, constants, bootstrap)
├── uninstall.php                  # Clean uninstall (removes tables, options, transients)
├── readme.txt                     # WordPress.org readme
├── includes/
│   ├── class-plugin.php           # Bootstrap, hooks, enqueue scripts
│   ├── class-activator.php        # DB table creation, default options
│   ├── class-deactivator.php      # Transient cleanup on deactivation
│   ├── class-autoloader.php       # PSR-4 style autoloader
│   ├── llm/
│   │   ├── class-provider-interface.php    # LLM provider contract
│   │   ├── class-gemini-provider.php       # Google Gemini implementation
│   │   ├── class-openai-provider.php       # OpenAI implementation
│   │   ├── class-anthropic-provider.php    # Anthropic implementation
│   │   └── class-provider-factory.php      # Provider instantiation
│   ├── content/
│   │   ├── class-site-crawler.php          # Crawls pages/posts, extracts content
│   │   ├── class-prompt-builder.php        # Builds LLM prompt from knowledge base
│   │   └── class-navigation-mapper.php     # Generates site navigation structure
│   ├── multilingual/
│   │   └── class-language-detector.php     # Detects language from plugins or manual setting
│   ├── chat/
│   │   ├── class-chat-endpoint.php         # REST API endpoint for chat (SSE streaming)
│   │   ├── class-conversation.php          # Conversation history management
│   │   └── class-rate-limiter.php          # Rate limiting per session
│   └── admin/
│       ├── class-admin-page.php            # Admin UI rendering
│       └── class-settings.php              # Settings API integration
├── public/
│   ├── js/chat-widget.js          # Frontend widget (vanilla JS)
│   └── css/chat-widget.css        # Widget styles
├── admin/
│   ├── js/admin.js                # Admin panel JavaScript
│   └── css/admin.css              # Admin panel styles
└── languages/                     # Translation files (future)
```

---

## License

This plugin is licensed under the GNU General Public License v2 or later.

```
Amalio - AI-powered WordPress chatbot
Copyright (C) 2026

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License along
with this program; if not, write to the Free Software Foundation, Inc.,
51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
```
