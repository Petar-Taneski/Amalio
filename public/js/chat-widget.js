(function () {
	'use strict';

	if (typeof aichatConfig === 'undefined') return;

	var config = aichatConfig;
	var isOpen = false;
	var isStreaming = false;
	var STORAGE_PREFIX = 'aichat_';
	var originalTitle = document.title;
	var titleFlashInterval = null;
	var unreadCount = 0;

	config.language = detectPageLanguage();

	var DEFAULT_STRINGS = {
		chatDialog: 'Chat',
		openChat: 'Open chat',
		closeChat: 'Close chat',
		newConversation: 'New conversation',
		inputPlaceholder: 'Type a message...',
		inputLabel: 'Chat message',
		sendMessage: 'Send message',
		send: 'Send',
		disclaimer: 'Powered by AI. Responses may not always be accurate.',
		newMessage: 'New message',
		fallback: 'Sorry, I could not find an answer to your question.',
		callUs: 'Call us',
		emailUs: 'Email us',
		contactPage: 'Contact page',
		requestFailed: 'The chat is temporarily unavailable. Please try again.'
	};

	var ICONS = {
		chat: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H5.2L4 17.2V4h16v12z"/></svg>',
		headset: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/></svg>',
		robot: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M20 9V7c0-1.1-.9-2-2-2h-3c0-1.66-1.34-3-3-3S9 3.34 9 5H6c-1.1 0-2 .9-2 2v2c-1.66 0-3 1.34-3 3s1.34 3 3 3v4c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2v-4c1.66 0 3-1.34 3-3s-1.34-3-3-3zM7.5 11.5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5S9.83 13 9 13s-1.5-.67-1.5-1.5zM16 17H8v-2h8v2zm-1-4c-.83 0-1.5-.67-1.5-1.5S14.17 10 15 10s1.5.67 1.5 1.5S15.83 13 15 13z"/></svg>',
		heart: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>',
		medical: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/></svg>',
		question: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/></svg>',
		sparkle: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2L9.19 8.63 2 9.24l5.46 4.73L5.82 21 12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2z"/></svg>'
	};

	var AVATARS = {
		robot: '🤖', sparkle: '✨', headset: '🎧', medical: '✚', heart: '❤️'
	};

	checkStaleSession();
	var sessionId = getSessionId();
	registerTab();

	init();

	function init() {
		var widget = document.createElement('div');
		widget.className = 'aichat-widget aichat-' + config.position;
		if (config.openAnimation && config.openAnimation !== 'none') {
			widget.classList.add('aichat-anim-' + config.openAnimation);
		}
		if (config.bubblePulse) {
			widget.classList.add('aichat-pulse');
		}

		widget.style.setProperty('--aichat-color', config.color);
		widget.style.setProperty('--aichat-launcher-color', config.launcherColor || config.color);
		widget.style.setProperty('--aichat-send-color', config.sendButtonColor || config.color);
		widget.style.setProperty('--aichat-header-color', config.headerColor || config.color);
		widget.style.setProperty('--aichat-bot-bubble', config.botBubbleColor || '#f0f0f0');
		widget.style.setProperty('--aichat-user-message-text', config.userMessageTextColor || '#fff');
		widget.style.setProperty('--aichat-bot-text', config.botMessageTextColor || getReadableTextColor(config.botBubbleColor || '#f0f0f0'));
		widget.style.setProperty('--aichat-header-text', config.headerTextColor || '#fff');
		widget.style.setProperty('--aichat-launcher-icon', config.launcherIconColor || '#fff');
		widget.style.setProperty('--aichat-send-icon', config.sendIconColor || '#fff');

		var fontSizes = { small: '13px', medium: '14px', large: '16px' };
		widget.style.setProperty('--aichat-font-size', fontSizes[config.fontSize] || '14px');

		var title = config.title || 'Amalio';
		var disclaimer = config.disclaimerText || t('disclaimer');
		var toggleIcon = getToggleIconMarkup();

		widget.innerHTML =
			'<div class="aichat-panel" role="dialog" aria-label="' + escapeAttr(title || t('chatDialog')) + '" aria-modal="true">' +
				'<div class="aichat-header">' +
					'<div class="aichat-header-left">' +
						'<span class="aichat-header-title">' + escapeHtml(title) + '</span>' +
						'<span class="aichat-header-badge">AI</span>' +
					'</div>' +
					'<div class="aichat-header-actions">' +
						'<button class="aichat-newchat" aria-label="' + escapeAttr(t('newConversation')) + '" title="' + escapeAttr(t('newConversation')) + '">' +
							'<span class="aichat-control-symbol" aria-hidden="true">+</span>' +
						'</button>' +
						'<button class="aichat-close" aria-label="' + escapeAttr(t('closeChat')) + '" title="' + escapeAttr(t('closeChat')) + '">' +
							'<span class="aichat-control-symbol aichat-close-symbol" aria-hidden="true">&times;</span>' +
						'</button>' +
					'</div>' +
				'</div>' +
				'<div class="aichat-messages" role="log" aria-live="polite" tabindex="0"></div>' +
				'<div class="aichat-input-area">' +
					'<input type="text" class="aichat-input" placeholder="' + escapeAttr(t('inputPlaceholder')) + '" aria-label="' + escapeAttr(t('inputLabel')) + '" />' +
					'<button class="aichat-send" aria-label="' + escapeAttr(t('sendMessage')) + '" title="' + escapeAttr(t('sendMessage')) + '"><span class="aichat-send-symbol" aria-hidden="true">&#10148;</span></button>' +
				'</div>' +
				'<div class="aichat-disclaimer">' + escapeHtml(disclaimer) + '</div>' +
			'</div>' +
			'<button class="aichat-toggle" aria-label="' + escapeAttr(t('openChat')) + '">' + toggleIcon + '</button>';

		document.body.appendChild(widget);

		var toggle = widget.querySelector('.aichat-toggle');
		var close = widget.querySelector('.aichat-close');
		var newchat = widget.querySelector('.aichat-newchat');
		var input = widget.querySelector('.aichat-input');
		var send = widget.querySelector('.aichat-send');
		var panel = widget.querySelector('.aichat-panel');
		var messages = widget.querySelector('.aichat-messages');

		cropLauncherIcon(toggle);

		restoreMessages(messages);

		toggle.addEventListener('click', function () {
			isOpen = !isOpen;
			panel.classList.toggle('aichat-open', isOpen);
			document.body.classList.toggle('aichat-mobile-open', isOpen);
			if (isOpen) {
				input.focus();
				if (messages.children.length === 0) {
					showWelcome(messages);
				}
				scrollToBottom(messages);
				clearTitleNotification();
			}
		});

		close.addEventListener('click', function () {
			isOpen = false;
			panel.classList.remove('aichat-open');
			document.body.classList.remove('aichat-mobile-open');
		});

		newchat.addEventListener('click', function () {
			if (isStreaming) return;
			clearSession();
			sessionId = getSessionId();
			messages.innerHTML = '';
			showWelcome(messages);
		});

		input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey) {
				e.preventDefault();
				sendMessage(input, send, messages);
			}
			if (e.key === 'Escape') {
				isOpen = false;
				panel.classList.remove('aichat-open');
				document.body.classList.remove('aichat-mobile-open');
			}
		});

		send.addEventListener('click', function () {
			sendMessage(input, send, messages);
		});

		window.addEventListener('storage', function (e) {
			if (e.key === STORAGE_PREFIX + 'messages') {
				messages.innerHTML = '';
				restoreMessages(messages);
			}
		});

		window.addEventListener('focus', function () {
			if (isOpen) {
				clearTitleNotification();
			}
		});
	}

	function showWelcome(messagesEl) {
		if (config.welcomeMessage) {
			appendMessage('assistant', config.welcomeMessage, true);
		}
		showSuggestedQuestions(messagesEl);
	}

	function showSuggestedQuestions(messagesEl) {
		var questions = config.suggestedQuestions;
		if (!questions || !questions.length) return;

		var existing = messagesEl.querySelector('.aichat-suggestions');
		if (existing) return;

		var container = document.createElement('div');
		container.className = 'aichat-suggestions';

		for (var i = 0; i < questions.length; i++) {
			var btn = document.createElement('button');
			btn.className = 'aichat-suggestion-btn';
			btn.textContent = questions[i];
			btn.addEventListener('click', (function (q) {
				return function () {
					var suggestionsEl = messagesEl.querySelector('.aichat-suggestions');
					if (suggestionsEl) suggestionsEl.remove();

					var input = document.querySelector('.aichat-input');
					var send = document.querySelector('.aichat-send');
					input.value = q;
					sendMessage(input, send, messagesEl);
				};
			})(questions[i]));
			container.appendChild(btn);
		}

		messagesEl.appendChild(container);
		scrollToBottom(messagesEl);
	}

	function sendMessage(input, sendBtn, messagesEl) {
		var text = input.value.trim();
		if (!text || isStreaming) return;

		var suggestionsEl = messagesEl.querySelector('.aichat-suggestions');
		if (suggestionsEl) suggestionsEl.remove();

		appendMessage('user', text, true);
		input.value = '';
		isStreaming = true;
		sendBtn.disabled = true;

		var typingEl = showTypingIndicator(messagesEl);

		fetchStream(text, typingEl, messagesEl, function () {
			isStreaming = false;
			sendBtn.disabled = false;
			input.focus();
		});
	}

	function showTypingIndicator(messagesEl) {
		var div = document.createElement('div');
		div.className = 'aichat-message aichat-message-assistant aichat-typing';

		var bubble = document.createElement('div');
		bubble.className = 'aichat-bubble';
		bubble.innerHTML = '<span class="aichat-dots"><span></span><span></span><span></span></span>';

		div.appendChild(bubble);
		messagesEl.appendChild(div);
		scrollToBottom(messagesEl);

		return div;
	}

	function fetchStream(message, typingEl, messagesEl, onDone) {
		var rawText = '';
		var bubble = null;

		function postChat(url) {
			return fetch(url, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce,
			},
			body: JSON.stringify({
				message: message,
				session_id: sessionId,
				language: config.language,
				stream: true,
			}),
			});
		}

		postChat(config.restUrl + '/chat')
			.then(function (response) {
				if (response.status === 404 && config.restFallbackUrl) {
					return postChat(config.restFallbackUrl);
				}

				return response;
			})
			.then(function (response) {
				if (!response.ok) {
					return response.text().then(function (body) {
						var errorMessage = t('requestFailed');

						try {
							var err = JSON.parse(body);
							errorMessage = err.message || (err.data && err.data.message) || errorMessage;
						} catch (e) {
							if (body && !/<(?:!doctype|html)\b/i.test(body)) {
								errorMessage = stripHtml(body).trim() || errorMessage;
							}
						}

						throw new Error(errorMessage);
					});
				}

				var reader = response.body.getReader();
				var decoder = new TextDecoder();
				var buffer = '';

				function read() {
					reader.read().then(function (result) {
						if (result.done) {
							finishStream();
							return;
						}

						buffer += decoder.decode(result.value, { stream: true });
						var lines = buffer.split('\n');
						buffer = lines.pop();

						for (var i = 0; i < lines.length; i++) {
							var line = lines[i].trim();
							if (line.indexOf('data: ') !== 0) continue;

							var payload = line.substring(6);
							if (payload === '[DONE]') {
								finishStream();
								return;
							}

							try {
								var data = JSON.parse(payload);
								if (data.content) {
									if (!bubble) {
										typingEl.remove();
										bubble = appendMessage('assistant', '', false);
									}
									rawText += data.content;
									bubble.textContent = rawText;
									scrollToBottom(bubble);
								}
								if (data.error) {
									typingEl.remove();
									appendMessage('assistant', t('requestFailed'), false);
									onDone();
									return;
								}
							} catch (e) { /* skip malformed chunks */ }
						}

						read();
					});
				}

				function finishStream() {
					typingEl.remove();
					rawText = rawText.trim();

					if (!rawText) {
						rawText = buildFallbackMessage();
					}

					if (!bubble) {
						bubble = appendMessage('assistant', '', false);
					}
					bubble.innerHTML = renderMarkdown(rawText);
					saveMessage('assistant', rawText);
					notifyNewMessage();
					onDone();
				}

				read();
			})
			.catch(function (err) {
				typingEl.remove();
				var errorMsg = err.message || buildFallbackMessage();
				appendMessage('assistant', errorMsg, false);
				notifyNewMessage();
				onDone();
			});
	}

	function buildFallbackMessage() {
		var msg = t('fallback');

		if (config.contactPhone) {
			msg += '\n\n📞 ' + t('callUs') + ': ' + config.contactPhone;
		}
		if (config.contactEmail) {
			msg += '\n✉️ ' + t('emailUs') + ': ' + config.contactEmail;
		}
		if (config.contactUrl) {
			msg += '\n🔗 [' + t('contactPage') + '](' + config.contactUrl + ')';
		}

		return msg;
	}

	// --- Tab title notification ---

	function notifyNewMessage() {
		playNotificationSound();

		if (document.hasFocus() && isOpen) return;

		unreadCount++;
		startTitleFlash();
	}

	function startTitleFlash() {
		if (titleFlashInterval) return;

		var flashTitle = '(' + unreadCount + ') ' + t('newMessage');
		var showFlash = true;

		titleFlashInterval = setInterval(function () {
			document.title = showFlash ? flashTitle : originalTitle;
			showFlash = !showFlash;
		}, 1500);
	}

	function clearTitleNotification() {
		unreadCount = 0;
		if (titleFlashInterval) {
			clearInterval(titleFlashInterval);
			titleFlashInterval = null;
		}
		document.title = originalTitle;
	}

	// --- Sound notification ---

	function playNotificationSound() {
		if (!config.soundEnabled) return;

		try {
			var ctx = new (window.AudioContext || window.webkitAudioContext)();
			var osc = ctx.createOscillator();
			var gain = ctx.createGain();

			osc.connect(gain);
			gain.connect(ctx.destination);

			osc.frequency.setValueAtTime(880, ctx.currentTime);
			osc.frequency.setValueAtTime(1047, ctx.currentTime + 0.1);
			gain.gain.setValueAtTime(0.08, ctx.currentTime);
			gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);

			osc.start(ctx.currentTime);
			osc.stop(ctx.currentTime + 0.3);
		} catch (e) { /* audio not supported */ }
	}

	function renderMarkdown(text) {
		var escaped = text
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');

		// Markdown links: [text](url) → clickable <a> tags
		escaped = escaped.replace(
			/\[([^\]]+)\]\(([^)]+)\)/g,
			'<a href="$2" class="aichat-link">$1</a>'
		);

		// Bold: **text** → <strong>
		escaped = escaped.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');

		// Line breaks
		escaped = escaped.replace(/\n/g, '<br>');

		return escaped;
	}

	function appendMessage(role, text, persist) {
		var messagesEl = document.querySelector('.aichat-messages');
		var div = document.createElement('div');
		div.className = 'aichat-message aichat-message-' + role;

		var row = document.createElement('div');
		row.className = 'aichat-message-row';

		if (role === 'assistant') {
			appendAssistantAvatar(row);
		}

		var bubble = document.createElement('div');
		bubble.className = 'aichat-bubble';

		if (role === 'assistant' && text) {
			bubble.innerHTML = renderMarkdown(text);
		} else {
			bubble.textContent = text;
		}

		row.appendChild(bubble);

		var time = document.createElement('span');
		time.className = 'aichat-time';
		time.textContent = formatTime(new Date());

		div.appendChild(row);
		div.appendChild(time);
		messagesEl.appendChild(div);
		scrollToBottom(messagesEl);

		if (persist && text) {
			saveMessage(role, text);
		}

		return bubble;
	}

	function formatTime(date) {
		var h = date.getHours();
		var m = date.getMinutes();
		return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
	}

	function scrollToBottom(el) {
		var container = document.querySelector('.aichat-messages');
		container.scrollTop = container.scrollHeight;
	}

	// --- Language detection ---

	function detectPageLanguage() {
		if (config.siteLanguage && config.siteLanguage !== 'auto') {
			return config.siteLanguage;
		}
		if (config.language) {
			return config.language;
		}
		var htmlLang = document.documentElement.lang;
		if (htmlLang) {
			return htmlLang.split('-')[0].toLowerCase();
		}
		return config.language || 'en';
	}

	// --- Session persistence via localStorage ---

	function getSessionId() {
		var stored = localStorage.getItem(STORAGE_PREFIX + 'session');
		if (stored) return stored;

		var id = 'sess_' + Date.now().toString(36) + '_' + Math.random().toString(36).substring(2, 9);
		localStorage.setItem(STORAGE_PREFIX + 'session', id);
		return id;
	}

	function saveMessage(role, text) {
		var messages = JSON.parse(localStorage.getItem(STORAGE_PREFIX + 'messages') || '[]');
		messages.push({ role: role, text: text, time: new Date().toISOString() });
		localStorage.setItem(STORAGE_PREFIX + 'messages', JSON.stringify(messages));
	}

	function restoreMessages(messagesEl) {
		var stored = JSON.parse(localStorage.getItem(STORAGE_PREFIX + 'messages') || '[]');
		for (var i = 0; i < stored.length; i++) {
			var msg = stored[i];
			var div = document.createElement('div');
			div.className = 'aichat-message aichat-message-' + msg.role;

			var row = document.createElement('div');
			row.className = 'aichat-message-row';

			if (msg.role === 'assistant') {
				appendAssistantAvatar(row);
			}

			var bubble = document.createElement('div');
			bubble.className = 'aichat-bubble';

			if (msg.role === 'assistant' && msg.text) {
				bubble.innerHTML = renderMarkdown(msg.text);
			} else {
				bubble.textContent = msg.text;
			}

			row.appendChild(bubble);

			var time = document.createElement('span');
			time.className = 'aichat-time';
			time.textContent = msg.time ? formatTime(new Date(msg.time)) : '';

			div.appendChild(row);
			div.appendChild(time);
			messagesEl.appendChild(div);
		}
	}

	function clearSession() {
		localStorage.removeItem(STORAGE_PREFIX + 'session');
		localStorage.removeItem(STORAGE_PREFIX + 'messages');
		localStorage.removeItem(STORAGE_PREFIX + 'tabs');
		localStorage.removeItem(STORAGE_PREFIX + 'closing');
	}

	/**
	 * Tab counting: track open tabs so we can clear the session
	 * only when ALL tabs of this site are closed.
	 *
	 * - pageshow: tab opened or navigated here → increment
	 * - pagehide: tab closed or navigating away → decrement
	 * - If count hits 0, set a "closing" timestamp
	 * - Next pageshow cancels it (was just navigation)
	 * - If no pageshow comes, checkStaleSession() clears on next visit
	 */
	function registerTab() {
		var tabKey = STORAGE_PREFIX + 'tabs';
		var closingKey = STORAGE_PREFIX + 'closing';

		window.addEventListener('pageshow', function () {
			localStorage.removeItem(closingKey);
			var count = parseInt(localStorage.getItem(tabKey) || '0', 10);
			localStorage.setItem(tabKey, count + 1);
		});

		window.addEventListener('pagehide', function () {
			var count = parseInt(localStorage.getItem(tabKey) || '1', 10) - 1;

			if (count <= 0) {
				localStorage.setItem(tabKey, '0');
				localStorage.setItem(closingKey, Date.now().toString());
			} else {
				localStorage.setItem(tabKey, count.toString());
			}
		});
	}

	function checkStaleSession() {
		var closingTime = localStorage.getItem(STORAGE_PREFIX + 'closing');
		if (!closingTime) return;

		var elapsed = Date.now() - parseInt(closingTime, 10);
		if (elapsed > 3000) {
			clearSession();
		}
	}

	function getToggleIconMarkup() {
		if (config.icon === 'custom' && config.iconCustom) {
			return '<img src="' + escapeAttr(config.iconCustom) + '" class="aichat-toggle-img" alt="" />';
		}

		return ICONS[config.icon] || ICONS.chat;
	}

	function cropLauncherIcon(button) {
		var image = button.querySelector('.aichat-toggle-img');
		if (!image) return;

		function crop() {
			if (!image.naturalWidth || !image.naturalHeight) return;

			try {
				var maxDimension = 256;
				var scale = Math.min(1, maxDimension / Math.max(image.naturalWidth, image.naturalHeight));
				var width = Math.max(1, Math.round(image.naturalWidth * scale));
				var height = Math.max(1, Math.round(image.naturalHeight * scale));
				var source = document.createElement('canvas');
				source.width = width;
				source.height = height;

				var sourceContext = source.getContext('2d');
				sourceContext.drawImage(image, 0, 0, width, height);

				var pixels = sourceContext.getImageData(0, 0, width, height).data;
				var minX = width;
				var minY = height;
				var maxX = -1;
				var maxY = -1;

				for (var y = 0; y < height; y++) {
					for (var x = 0; x < width; x++) {
						if (pixels[(y * width + x) * 4 + 3] > 16) {
							minX = Math.min(minX, x);
							minY = Math.min(minY, y);
							maxX = Math.max(maxX, x);
							maxY = Math.max(maxY, y);
						}
					}
				}

				if (maxX < minX || maxY < minY) return;

				var padding = Math.ceil(Math.max(maxX - minX + 1, maxY - minY + 1) * 0.08);
				minX = Math.max(0, minX - padding);
				minY = Math.max(0, minY - padding);
				maxX = Math.min(width - 1, maxX + padding);
				maxY = Math.min(height - 1, maxY + padding);

				var output = document.createElement('canvas');
				output.width = maxX - minX + 1;
				output.height = maxY - minY + 1;
				output.getContext('2d').drawImage(source, minX, minY, output.width, output.height, 0, 0, output.width, output.height);
				image.src = output.toDataURL('image/png');
			} catch (e) {
				// Cross-origin images cannot be read; the CSS sizing remains as a fallback.
			}
		}

		if (image.complete) {
			crop();
		} else {
			image.addEventListener('load', crop, { once: true });
		}
	}

	function appendAssistantAvatar(row) {
		if (!config.botAvatar || config.botAvatar === 'none') return;

		var av = document.createElement('span');
		av.className = 'aichat-avatar';

		if (config.botAvatar === 'custom' && config.avatarCustom) {
			var img = document.createElement('img');
			img.className = 'aichat-avatar-img';
			img.src = config.avatarCustom;
			img.alt = '';
			av.appendChild(img);
		} else {
			av.textContent = AVATARS[config.botAvatar] || '';
		}

		row.appendChild(av);
	}

	function escapeAttr(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/"/g, '&quot;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');
	}

	function escapeHtml(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');
	}

	function t(key) {
		var translations = window.AICHAT_I18N || {};
		var language = translations[config.language] || translations.en || {};

		return language[key] || DEFAULT_STRINGS[key] || key;
	}

	function stripHtml(value) {
		return String(value)
			.replace(/<script[\s\S]*?<\/script>/gi, '')
			.replace(/<style[\s\S]*?<\/style>/gi, '')
			.replace(/<[^>]+>/g, ' ')
			.replace(/\s+/g, ' ');
	}

	function getReadableTextColor(hex) {
		var color = String(hex || '').replace('#', '');

		if (color.length === 3) {
			color = color[0] + color[0] + color[1] + color[1] + color[2] + color[2];
		}

		if (!/^[0-9a-f]{6}$/i.test(color)) {
			return '#222';
		}

		var r = parseInt(color.substring(0, 2), 16);
		var g = parseInt(color.substring(2, 4), 16);
		var b = parseInt(color.substring(4, 6), 16);
		var brightness = (r * 299 + g * 587 + b * 114) / 1000;

		return brightness < 140 ? '#fff' : '#222';
	}
})();
