# How Amalio works

Amalio is a chatbot you install on a WordPress site like any other plugin. It reads the site, and from then on it answers visitors' questions using only what's on that site, with links to the pages it got the answer from.

This page walks through what happens behind the chat bubble.

## What happens when a visitor asks something

1. The visitor types a question in the chat widget (`public/js/chat-widget.js`).
2. The widget sends it to the plugin's own REST endpoint, `/chat` (`includes/chat/class-chat-endpoint.php`), together with a session id and the page's language.
3. The rate limiter checks that this session hasn't gone over its messages per hour.
4. The question is saved, and the last 20 messages of the conversation are loaded, so the bot remembers what was said earlier.
5. The prompt builder puts together everything the model needs: who the bot is, the rules it has to follow, which language to answer in, and the content of the whole site.
6. That goes to whichever model the site owner picked (Gemini, OpenAI or Claude).
7. The answer streams back word by word to the widget, and the full reply is saved to the conversation.

## How it learns a site

There's no training and no setup. When you install it, or press "Re-index Content" in the settings, three things happen:

- **The crawler** (`includes/content/class-site-crawler.php`) goes through every published page and post, renders it the way WordPress would, strips it down to plain text and keeps the title, the URL, a short excerpt and any outside links on the page. It also looks for an email address and a phone number, so the bot can send people to a real contact when it can't help.
- **The navigation mapper** (`includes/content/class-navigation-mapper.php`) reads the site's menus and page hierarchy, so the bot knows how the site is organised and can point people to the right section.
- **The prompt builder** (`includes/content/class-prompt-builder.php`) turns all of that into one knowledge block: site pages in full, blog posts as titles with links, and outside links listed separately. Anything the owner adds in the custom knowledge editor goes in too, and pages the owner excluded are left out.

That block is cached for a day. Whenever a post is saved or a menu changes, the cache is cleared, so the bot never answers from an old version of the site.

## How it answers

Every request starts with a fixed set of rules for the model:

- answer only from the site content it was given
- link to the page whenever it mentions one, and list all sources at the end when an answer pulls from several pages
- if the site doesn't have the answer, say so and send the visitor to the team's contact details
- never make things up, never send back an empty reply, keep it short

This is why the bot stays on topic. It isn't guessing from what the model knows about the world; it's reading this one site and pointing back to it.

## Why there's no vector database

A lot of chatbots split content into chunks, turn them into embeddings and search them for every question. Amalio doesn't. Most business websites are small enough to fit into a modern model's context window in one go, so the plugin sends the whole site every time. That keeps it simple to install (no external database, no extra service to pay for) and means it never misses an answer because a search picked the wrong chunk. The trade-off is that it isn't meant for very large sites with thousands of pages.

## Choosing a model

The plugin talks to three providers through their APIs directly, with no framework in between (`includes/llm/`):

- **Google Gemini** (the default, for example Gemini 2.5 Flash or Pro)
- **OpenAI** (GPT-4.1, GPT-4o and their mini versions)
- **Anthropic** (Claude Sonnet and Haiku)

Each provider is a small class that follows the same interface, so the rest of the plugin doesn't care which one is in use. The provider factory picks the one set in the settings. Replies are streamed with Server-Sent Events, so visitors see the answer appear instead of waiting for the whole thing.

## Languages

The language detector (`includes/multilingual/class-language-detector.php`) works out which language the visitor is reading the site in. It understands the common translation plugins (TranslatePress, WPML and Polylang), and the owner can also set the language by hand. The bot is then told to answer in that language. It supports more than 20, including Macedonian, Albanian, Serbian and Turkish. When the site is re-indexed, the widget's own texts (the welcome message, the suggested questions, the disclaimer) are translated into the site's language too.

## Keeping it safe and cheap

- A rate limit per session, so one visitor can't run up the API bill.
- Everything follows WordPress's own rules: inputs sanitised, outputs escaped, nonces and permission checks on the admin actions, and only admins can trigger a re-index.
- Conversations are stored in the plugin's own database table, and old sessions are cleaned up.
- Uninstalling removes all of its tables, settings and cached data.

## Where things live

| Folder | What's in it |
|---|---|
| `includes/content/` | crawling the site, reading menus, building the knowledge block |
| `includes/chat/` | the REST endpoint, conversation history, rate limiting |
| `includes/llm/` | one class per model provider, and the factory that picks one |
| `includes/multilingual/` | language detection |
| `includes/admin/` | the settings page and options |
| `public/` | the chat widget the visitor sees (JavaScript and CSS) |
| `admin/` | scripts and styles for the settings page |
