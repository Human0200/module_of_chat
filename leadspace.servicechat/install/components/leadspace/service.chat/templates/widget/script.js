(function (window) {
    'use strict';

    function LeadspaceServiceChatWidget(config) {
        this.root = document.getElementById(config.rootId);
        if (!this.root) {
            return;
        }

        this.windowEl = this.root.querySelector('[data-role="window"]');
        this.launcherBtn = this.root.querySelector('[data-role="launcher"]');
        this.closeBtn = this.root.querySelector('[data-role="close"]');
        this.badgeEl = this.root.querySelector('[data-role="badge"]');
        this.messagesBox = this.root.querySelector('[data-role="messages"]');
        this.form = this.root.querySelector('[data-role="form"]');
        this.input = this.root.querySelector('[data-role="input"]');
        this.submitBtn = this.root.querySelector('[data-role="submit"]');
        this.attachBtn = this.root.querySelector('[data-role="attach"]');
        this.fileInput = this.root.querySelector('[data-role="file-input"]');
        this.pendingBox = this.root.querySelector('[data-role="pending"]');
        this.errorBox = this.root.querySelector('[data-role="error"]');
        this.composerWrap = this.root.querySelector('[data-role="composer-wrap"]');
        this.subtitleEl = this.root.querySelector('[data-role="subtitle"]');
        this.guestCard = this.root.querySelector('[data-role="guest-card"]');
        this.guestForm = this.root.querySelector('[data-role="guest-form"]');
        this.guestNameInput = this.root.querySelector('[data-role="guest-name"]');
        this.guestPhoneInput = this.root.querySelector('[data-role="guest-phone"]');
        this.guestSubmitBtn = this.root.querySelector('[data-role="guest-submit"]');

        this.isOpen = false;
        this.needsGuestForm = Boolean(config.needsGuestForm);
        this.unreadCount = 0;
        this.pendingFiles = [];
        this.dragDepth = 0;
        this.lastMessageId = 0;
        this.knownIds = {};
        this.pollIntervalMs = Math.max(2000, parseInt(config.pollIntervalMs || 5000, 10));
        this.pollTimer = null;
        this.isSending = false;

        if (Array.isArray(config.messages)) {
            config.messages.forEach(function (msg) {
                var id = parseInt(msg.id, 10);
                if (id > 0) {
                    this.knownIds[id] = true;
                    if (id > this.lastMessageId) {
                        this.lastMessageId = id;
                    }
                }
            }, this);
        }

        this.bindEvents();
        this.updateSendState();
        if (!this.needsGuestForm) {
            this.startPolling();
        }
    }

    LeadspaceServiceChatWidget.prototype.bindEvents = function () {
        var self = this;

        this.launcherBtn.addEventListener('click', function () {
            self.toggle();
        });

        this.closeBtn.addEventListener('click', function () {
            self.close();
        });

        this.form.addEventListener('submit', function (e) {
            e.preventDefault();
            self.sendMessage();
        });

        if (this.guestForm) {
            this.guestForm.addEventListener('submit', function (e) {
                e.preventDefault();
                self.registerGuest();
            });
        }

        this.input.addEventListener('input', function () {
            self.updateSendState();
        });

        this.input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                self.sendMessage();
            }
        });

        if (this.attachBtn && this.fileInput) {
            this.attachBtn.addEventListener('click', function () {
                self.fileInput.click();
            });

            this.fileInput.addEventListener('change', function () {
                if (self.fileInput.files && self.fileInput.files.length > 0) {
                    self.addFiles(self.fileInput.files);
                    self.fileInput.value = '';
                }
            });
        }

        if (this.windowEl) {
            this.windowEl.addEventListener('dragenter', function (e) {
                if (!e.dataTransfer || !e.dataTransfer.types || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') === -1) {
                    return;
                }
                e.preventDefault();
                self.dragDepth += 1;
                self.windowEl.classList.add('is-dragover');
            });

            this.windowEl.addEventListener('dragover', function (e) {
                if (!e.dataTransfer || !e.dataTransfer.types || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') === -1) {
                    return;
                }
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
            });

            this.windowEl.addEventListener('dragleave', function () {
                if (self.dragDepth > 0) {
                    self.dragDepth -= 1;
                }
                if (self.dragDepth === 0) {
                    self.windowEl.classList.remove('is-dragover');
                }
            });

            this.windowEl.addEventListener('drop', function (e) {
                e.preventDefault();
                self.dragDepth = 0;
                self.windowEl.classList.remove('is-dragover');
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    self.addFiles(e.dataTransfer.files);
                }
            });
        }

        this.input.addEventListener('paste', function (e) {
            if (e.clipboardData && e.clipboardData.files && e.clipboardData.files.length > 0) {
                e.preventDefault();
                self.addFiles(e.clipboardData.files);
            }
        });
    };

    LeadspaceServiceChatWidget.prototype.addFiles = function (fileList) {
        var self = this;
        Array.prototype.forEach.call(fileList, function (file) {
            self.pendingFiles.push(file);
        });
        this.renderPendingFiles();
        this.updateSendState();
    };

    LeadspaceServiceChatWidget.prototype.renderPendingFiles = function () {
        var self = this;
        if (!this.pendingBox) {
            return;
        }
        this.pendingBox.innerHTML = '';

        if (this.pendingFiles.length === 0) {
            this.pendingBox.style.display = 'none';
            return;
        }

        this.pendingBox.style.display = 'flex';
        this.pendingFiles.forEach(function (file, index) {
            var chip = document.createElement('span');
            chip.className = 'ls-sc-widget__chip';

            var nameSpan = document.createElement('span');
            nameSpan.textContent = file.name;

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'ls-sc-widget__chip-remove';
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', function () {
                self.pendingFiles.splice(index, 1);
                self.renderPendingFiles();
                self.updateSendState();
            });

            chip.appendChild(nameSpan);
            chip.appendChild(removeBtn);
            this.pendingBox.appendChild(chip);
        }, this);
    };

    LeadspaceServiceChatWidget.prototype.updateSendState = function () {
        var hasContent = ((this.input.value || '').trim() !== '') || this.pendingFiles.length > 0;
        if (hasContent) {
            this.submitBtn.classList.add('is-active');
        } else {
            this.submitBtn.classList.remove('is-active');
        }
    };

    LeadspaceServiceChatWidget.prototype.toggle = function () {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    };

    LeadspaceServiceChatWidget.prototype.open = function () {
        this.isOpen = true;
        this.root.classList.add('ls-sc-widget--open');
        this.windowEl.setAttribute('aria-hidden', 'false');
        this.unreadCount = 0;
        this.updateBadge();
        this.scrollToBottom();
        this.input.focus();
    };

    LeadspaceServiceChatWidget.prototype.close = function () {
        this.isOpen = false;
        this.root.classList.remove('ls-sc-widget--open');
        this.windowEl.setAttribute('aria-hidden', 'true');
    };

    LeadspaceServiceChatWidget.prototype.updateBadge = function () {
        if (!this.badgeEl) {
            return;
        }
        if (this.unreadCount > 0) {
            this.badgeEl.textContent = String(this.unreadCount);
            this.badgeEl.style.display = 'inline-block';
        } else {
            this.badgeEl.style.display = 'none';
            this.badgeEl.textContent = '0';
        }
    };

    LeadspaceServiceChatWidget.prototype.showError = function (text) {
        if (!this.errorBox) {
            return;
        }
        if (!text) {
            this.errorBox.style.display = 'none';
            this.errorBox.textContent = '';
            return;
        }
        this.errorBox.textContent = text;
        this.errorBox.style.display = 'block';
    };

    LeadspaceServiceChatWidget.prototype.registerGuest = function () {
        var self = this;
        var fullName = this.guestNameInput ? (this.guestNameInput.value || '').trim() : '';
        var phone = this.guestPhoneInput ? (this.guestPhoneInput.value || '').trim() : '';
        if (!fullName || !phone) {
            this.showError('Укажите ФИО и телефон.');
            return;
        }

        if (this.guestSubmitBtn) {
            this.guestSubmitBtn.disabled = true;
        }
        this.showError('');

        BX.ajax.runAction('leadspace:servicechat.api.Chat.registerGuest', {
            data: {
                fullName: fullName,
                phone: phone
            }
        }).then(function (response) {
            if (self.guestSubmitBtn) {
                self.guestSubmitBtn.disabled = false;
            }
            self.needsGuestForm = false;
            if (self.guestCard) {
                self.guestCard.style.display = 'none';
            }
            if (self.composerWrap) {
                self.composerWrap.style.display = '';
            }
            if (self.subtitleEl && response && response.data && response.data.user) {
                self.subtitleEl.textContent = response.data.user.fullName || fullName;
            }
            if (response && response.data && Array.isArray(response.data.messages)) {
                response.data.messages.forEach(function (msg) {
                    self.appendMessage(msg);
                });
            }
            self.startPolling();
            self.scrollToBottom();
            if (self.input) {
                self.input.focus();
            }
        }, function (response) {
            if (self.guestSubmitBtn) {
                self.guestSubmitBtn.disabled = false;
            }
            var errMsg = (response && response.errors && response.errors[0] && response.errors[0].message)
                ? response.errors[0].message
                : 'Не удалось начать диалог.';
            self.showError(errMsg);
        });
    };

    LeadspaceServiceChatWidget.prototype.sendMessage = function () {
        var self = this;
        var text = (this.input.value || '').trim();
        if ((!text && this.pendingFiles.length === 0) || this.isSending) {
            return;
        }

        this.isSending = true;
        this.submitBtn.disabled = true;
        this.showError('');

        var formData = new FormData();
        formData.append('text', text);
        this.pendingFiles.forEach(function (file) {
            formData.append('files[]', file, file.name);
        });

        BX.ajax.runAction('leadspace:servicechat.api.Chat.sendMessage', {
            data: formData
        }).then(function (response) {
            self.isSending = false;
            self.submitBtn.disabled = false;
            self.input.value = '';
            self.pendingFiles = [];
            self.renderPendingFiles();
            self.updateSendState();
            self.input.focus();

            if (response && response.data && response.data.message) {
                self.appendMessage(response.data.message);
                self.scrollToBottom();
            }
        }, function (response) {
            self.isSending = false;
            self.submitBtn.disabled = false;
            var errMsg = (response && response.errors && response.errors[0] && response.errors[0].message)
                ? response.errors[0].message
                : 'Не удалось отправить сообщение.';
            self.showError(errMsg);
        });
    };

    LeadspaceServiceChatWidget.prototype.startPolling = function () {
        if (this.pollTimer !== null) {
            return;
        }
        var self = this;
        this.pollTimer = window.setInterval(function () {
            self.fetchNewMessages();
        }, this.pollIntervalMs);
    };

    LeadspaceServiceChatWidget.prototype.fetchNewMessages = function () {
        var self = this;
        BX.ajax.runAction('leadspace:servicechat.api.Chat.getMessages', {
            data: { afterId: this.lastMessageId }
        }).then(function (response) {
            if (!response || !response.data || !Array.isArray(response.data.messages)) {
                return;
            }
            var added = false;
            response.data.messages.forEach(function (msg) {
                if (self.appendMessage(msg)) {
                    added = true;
                    if (!self.isOpen && msg.direction === 'out') {
                        self.unreadCount += 1;
                    }
                }
            });
            if (added) {
                self.updateBadge();
                if (self.isOpen) {
                    self.scrollToBottom();
                }
            }
        });
    };

    LeadspaceServiceChatWidget.prototype.appendMessage = function (msg) {
        var id = parseInt(msg.id, 10);
        if (id > 0 && this.knownIds[id]) {
            return false;
        }

        if (id > 0) {
            this.knownIds[id] = true;
            if (id > this.lastMessageId) {
                this.lastMessageId = id;
            }
        }

        var isIn = msg.direction === 'in';
        var item = document.createElement('div');
        item.className = 'ls-sc-wmsg ' + (isIn ? 'ls-sc-wmsg--in' : 'ls-sc-wmsg--out');
        if (id > 0) {
            item.setAttribute('data-msg-id', String(id));
        }

        var author = document.createElement('div');
        author.className = 'ls-sc-wmsg__author';
        author.textContent = msg.authorName || '';

        var bubble = document.createElement('div');
        bubble.className = 'ls-sc-wmsg__bubble';

        if (Array.isArray(msg.attachments) && msg.attachments.length > 0) {
            var attWrap = document.createElement('div');
            attWrap.className = 'ls-sc-wmsg__attachments';
            msg.attachments.forEach(function (att) {
                var link = document.createElement('a');
                link.href = att.url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';

                if (att.isImage) {
                    link.className = 'ls-sc-wmsg__img-link';
                    var img = document.createElement('img');
                    img.src = att.url;
                    img.alt = att.name || '';
                    img.className = 'ls-sc-wmsg__img';
                    link.appendChild(img);
                } else {
                    link.className = 'ls-sc-wmsg__file';
                    link.textContent = '📎 ' + (att.name || 'Файл');
                }
                attWrap.appendChild(link);
            });
            bubble.appendChild(attWrap);
        }

        if (msg.text) {
            var textDiv = document.createElement('div');
            textDiv.className = 'ls-sc-wmsg__text';
            textDiv.textContent = msg.text;
            bubble.appendChild(textDiv);
        }

        var time = document.createElement('div');
        time.className = 'ls-sc-wmsg__time';
        time.textContent = msg.createdAt || '';

        item.appendChild(author);
        item.appendChild(bubble);
        item.appendChild(time);
        this.messagesBox.appendChild(item);

        return true;
    };

    LeadspaceServiceChatWidget.prototype.scrollToBottom = function () {
        if (this.messagesBox) {
            this.messagesBox.scrollTop = this.messagesBox.scrollHeight;
        }
    };

    window.LeadspaceServiceChatWidget = LeadspaceServiceChatWidget;
})(window);
