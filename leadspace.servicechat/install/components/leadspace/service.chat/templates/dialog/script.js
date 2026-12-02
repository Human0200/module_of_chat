(function (window) {
    'use strict';

    function LeadspaceServiceChatDialog(config) {
        this.root = document.getElementById(config.rootId);
        if (!this.root) {
            return;
        }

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

        this.needsGuestForm = Boolean(config.needsGuestForm);
        this.pendingFiles = [];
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
        this.scrollToBottom();
        if (!this.needsGuestForm) {
            this.startPolling();
        }
    }

    LeadspaceServiceChatDialog.prototype.bindEvents = function () {
        var self = this;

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

        this.dragDepth = 0;
        this.root.addEventListener('dragenter', function (e) {
            if (!e.dataTransfer || !e.dataTransfer.types || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') === -1) {
                return;
            }
            e.preventDefault();
            self.dragDepth += 1;
            self.root.classList.add('is-dragover');
        });

        this.root.addEventListener('dragover', function (e) {
            if (!e.dataTransfer || !e.dataTransfer.types || Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') === -1) {
                return;
            }
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
        });

        this.root.addEventListener('dragleave', function () {
            if (self.dragDepth > 0) {
                self.dragDepth -= 1;
            }
            if (self.dragDepth === 0) {
                self.root.classList.remove('is-dragover');
            }
        });

        this.root.addEventListener('drop', function (e) {
            e.preventDefault();
            self.dragDepth = 0;
            self.root.classList.remove('is-dragover');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                self.addFiles(e.dataTransfer.files);
            }
        });

        this.input.addEventListener('paste', function (e) {
            if (e.clipboardData && e.clipboardData.files && e.clipboardData.files.length > 0) {
                e.preventDefault();
                self.addFiles(e.clipboardData.files);
            }
        });
    };

    LeadspaceServiceChatDialog.prototype.addFiles = function (fileList) {
        var self = this;
        Array.prototype.forEach.call(fileList, function (file) {
            self.pendingFiles.push(file);
        });
        this.renderPendingFiles();
        this.updateSendState();
    };

    LeadspaceServiceChatDialog.prototype.renderPendingFiles = function () {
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
            chip.className = 'ls-sc-dialog__chip';

            var nameSpan = document.createElement('span');
            nameSpan.textContent = file.name;

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'ls-sc-dialog__chip-remove';
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', function () {
                self.pendingFiles.splice(index, 1);
                self.renderPendingFiles();
                self.updateSendState();
            });

            chip.appendChild(nameSpan);
            chip.appendChild(removeBtn);
            self.pendingBox.appendChild(chip);
        });
    };

    LeadspaceServiceChatDialog.prototype.updateSendState = function () {
        var hasContent = ((this.input.value || '').trim() !== '') || this.pendingFiles.length > 0;
        if (hasContent) {
            this.submitBtn.classList.add('is-active');
        } else {
            this.submitBtn.classList.remove('is-active');
        }
    };

    LeadspaceServiceChatDialog.prototype.showError = function (text) {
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

    LeadspaceServiceChatDialog.prototype.registerGuest = function () {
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
                self.subtitleEl.textContent = 'Вы вошли как ' + (response.data.user.fullName || fullName);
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

    LeadspaceServiceChatDialog.prototype.sendMessage = function () {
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

    LeadspaceServiceChatDialog.prototype.startPolling = function () {
        if (this.pollTimer !== null) {
            return;
        }
        var self = this;
        this.pollTimer = window.setInterval(function () {
            self.fetchNewMessages();
        }, this.pollIntervalMs);
    };

    LeadspaceServiceChatDialog.prototype.fetchNewMessages = function () {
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
                }
            });
            if (added) {
                self.scrollToBottom();
            }
        });
    };

    LeadspaceServiceChatDialog.prototype.appendMessage = function (msg) {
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
        item.className = 'ls-sc-msg ' + (isIn ? 'ls-sc-msg--in' : 'ls-sc-msg--out');
        if (id > 0) {
            item.setAttribute('data-msg-id', String(id));
        }

        var author = document.createElement('div');
        author.className = 'ls-sc-msg__author';
        author.textContent = msg.authorName || '';

        var bubble = document.createElement('div');
        bubble.className = 'ls-sc-msg__bubble';

        if (Array.isArray(msg.attachments) && msg.attachments.length > 0) {
            var attWrap = document.createElement('div');
            attWrap.className = 'ls-sc-msg__attachments';
            msg.attachments.forEach(function (att) {
                var link = document.createElement('a');
                link.href = att.url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';

                if (att.isImage) {
                    link.className = 'ls-sc-msg__img-link';
                    var img = document.createElement('img');
                    img.src = att.url;
                    img.alt = att.name || '';
                    img.className = 'ls-sc-msg__img';
                    link.appendChild(img);
                } else {
                    link.className = 'ls-sc-msg__file';
                    link.textContent = '📎 ' + (att.name || 'Файл');
                }
                attWrap.appendChild(link);
            });
            bubble.appendChild(attWrap);
        }

        if (msg.text) {
            var textDiv = document.createElement('div');
            textDiv.className = 'ls-sc-msg__text';
            textDiv.textContent = msg.text;
            bubble.appendChild(textDiv);
        }

        var time = document.createElement('div');
        time.className = 'ls-sc-msg__time';
        time.textContent = msg.createdAt || '';

        item.appendChild(author);
        item.appendChild(bubble);
        item.appendChild(time);
        this.messagesBox.appendChild(item);

        return true;
    };

    LeadspaceServiceChatDialog.prototype.scrollToBottom = function () {
        if (this.messagesBox) {
            this.messagesBox.scrollTop = this.messagesBox.scrollHeight;
        }
    };

    window.LeadspaceServiceChatDialog = LeadspaceServiceChatDialog;
})(window);
