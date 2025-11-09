(() => {
	const API = {
		me: '/api/me.php',
		login: '/api/auth_login.php',
		register: '/api/auth_register.php',
		logout: '/api/auth_logout.php',
		list: '/api/blog_list.php',
		get: (id) => `/api/blog_get.php?id=${id}`,
		create: '/api/blog_create.php',
		update: '/api/blog_update.php',
		remove: '/api/blog_delete.php',
		uploadImage: '/api/upload_image.php',
		likeToggle: '/api/like_toggle.php',
		likeCount: (id) => `/api/like_count.php?post_id=${id}`,
		commentList: (id) => `/api/comment_list.php?post_id=${id}`,
		commentAdd: '/api/comment_add.php'
	};

	async function request(url, options = {}) {
		const res = await fetch(url, Object.assign({
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json' }
		}, options));
		const data = await res.json().catch(() => ({}));
		if (!res.ok) throw new Error(data.error || 'Request failed');
		return data;
	}

	function qs(sel) { return document.querySelector(sel); }
	function qsa(sel) { return Array.from(document.querySelectorAll(sel)); }

	function setAuthUI(user) {
		qsa('.auth-only').forEach(el => el.classList.toggle('hidden', !user));
		qsa('.guest-only').forEach(el => el.classList.toggle('hidden', !!user));
		const logoutBtn = qs('#btn-logout');
		const nameEl = qs('#nav-username');
		const avatarEl = qs('#nav-avatar');
		const avatarInput = qs('#nav-avatar-input');
		if (logoutBtn) logoutBtn.onclick = async () => {
			try { await request(API.logout, { method: 'POST' }); } catch {}
			location.href = '/index.html';
		};
		if (nameEl) {
			if (user && user.username) {
				nameEl.textContent = user.username;
				nameEl.classList.remove('hidden');
			} else {
				nameEl.textContent = '';
				nameEl.classList.add('hidden');
			}
		}
		if (avatarEl) {
			if (user && user.avatar_url) {
				avatarEl.src = user.avatar_url;
				avatarEl.classList.remove('hidden');
			} else if (user) {
				avatarEl.src = '/assets/favicon.svg';
				avatarEl.classList.remove('hidden');
			} else {
				avatarEl.classList.add('hidden');
			}
			if (avatarInput) {
				avatarEl.onclick = () => avatarInput.click();
				avatarInput.onchange = async () => {
					const file = avatarInput.files && avatarInput.files[0];
					if (!file) return;
					const fd = new FormData();
					fd.append('avatar', file);
					try {
						const res = await fetch('/api/avatar_upload.php', { method: 'POST', body: fd, credentials: 'same-origin' });
						const data = await res.json().catch(() => ({}));
						if (!res.ok) throw new Error(data.error || 'Failed to upload');
						avatarEl.src = data.url;
					} catch (e) { alert(e.message); }
				};
			}
		}
	}

	function getQueryParam(name) {
		const url = new URL(location.href);
		return url.searchParams.get(name);
	}

	async function loadAuth() {
		try {
			const { user } = await request(API.me);
			setAuthUI(user);
			return user;
		} catch (e) {
			setAuthUI(null);
			return null;
		}
	}

	async function loadHome() {
		const user = await loadAuth();
		const wrap = qs('#posts');
		wrap.innerHTML = '<div class="muted">Loading...</div>';
		
		// Redirect to login if not authenticated
		if (!user) {
			wrap.innerHTML = '<div class="muted">Please <a href="/login.html">login</a> to view blog posts.</div>';
			return;
		}
		
		try {
			const { posts } = await request(API.list);
			wrap.innerHTML = posts.map((p) => {
				const hasExcerpt = !!(p.excerpt && p.excerpt.trim());
				const date = new Date(p.created_at).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
				const avatar = (p.avatar_url && p.avatar_url.trim()) ? p.avatar_url : '/assets/favicon.svg';
				return `
				<div class="feed-item">
					<a href="/blog.html?id=${p.id}">
						<h3 class="feed-title">${escapeHtml(p.title)}</h3>
						${hasExcerpt ? `<div class=\"feed-sub\">${escapeHtml(p.excerpt).slice(0, 160)}${p.excerpt.length > 160 ? '…' : ''}</div>` : ''}
						<div class="feed-meta">
							<img class="feed-avatar" src="${avatar}" alt="${escapeHtml(p.author)}"/>
							<span class="feed-row">${escapeHtml(p.author)}</span>
							<span class="feed-row">${date}</span>
						</div>
					</a>
					<a href="/blog.html?id=${p.id}"><img data-post-id="${p.id}" class="feed-thumb" alt="thumbnail" /></a>
				</div>
			`;
			}).join('');

			// Lazy load thumbnails by fetching first image from each post
			const imgs = Array.from(wrap.querySelectorAll('.feed-thumb'));
			for (const img of imgs) {
				const id = img.getAttribute('data-post-id');
				try {
					const { post } = await request(API.get(id));
					let html = post.content || '';
					// Basic extract of first image src from HTML or Markdown
					let m = html.match(/<img[^>]+src=["']([^"']+)["'][^>]*>/i);
					if (!m) {
						const md = post.content || '';
						const mdm = md.match(/!\[[^\]]*\]\(([^\)]+)\)/);
						if (mdm) m = [null, mdm[1]];
					}
					if (m && m[1]) {
						img.src = m[1];
					} else {
						img.style.display = 'none';
					}
					// Inject actions row (likes/comments)
					const parent = img.closest('.feed-item');
					if (parent && !parent.querySelector('.feed-actions')) {
						const actions = document.createElement('div');
						actions.className = 'feed-actions';
						actions.innerHTML = `
							<button class="like-btn" data-like="${id}">❤ <span class="like-count">0</span></button>
							<a class="muted" href="/blog.html?id=${id}#comments">💬 <span class="comment-count">0</span></a>
						`;
						parent.querySelector('a').after(actions);
						try { const lc = await request(API.likeCount(id)); actions.querySelector('.like-count').textContent = lc.likes; } catch {}
						try { const cl = await request(API.commentList(id)); actions.querySelector('.comment-count').textContent = cl.count; } catch {}
						const likeBtn = actions.querySelector('button.like-btn');
						likeBtn.addEventListener('click', async (ev) => {
							ev.preventDefault(); ev.stopPropagation();
							try {
								const res = await request(API.likeToggle, { method: 'POST', body: JSON.stringify({ post_id: Number(id) }) });
								actions.querySelector('.like-count').textContent = res.likes;
								likeBtn.classList.toggle('liked', !!res.liked);
							} catch (e) { alert(e.message); }
						});
					}
				} catch {}
			}
		} catch (e) {
			wrap.innerHTML = `<div class="muted">Please <a href="/login.html">login</a> to view blog posts.</div>`;
		}
	}

	async function loadBlog() {
		const user = await loadAuth();
		if (!user) {
			location.href = '/login.html';
			return;
		}
		const id = getQueryParam('id');
			if (!id) { location.href = '/index.html'; return; }
		try {
			const { post } = await request(API.get(id));
			qs('#post-title').textContent = post.title;
			qs('#post-author').textContent = post.author;
			qs('#post-date').textContent = new Date(post.created_at).toLocaleString();
			const isHtml = /</.test(post.content || '');
			if (isHtml) {
				const safe = window.DOMPurify ? DOMPurify.sanitize(post.content || '') : (post.content || '');
				qs('#post-content').innerHTML = safe;
			} else {
				qs('#post-content').innerHTML = window.marked ? marked.parse(post.content || '') : `<pre>${escapeHtml(post.content || '')}</pre>`;
			}

			// owner actions
			if (user && user.username === post.author) {
				const actions = qs('#owner-actions');
				actions.classList.remove('hidden');
				qs('#edit-link').href = `/editor.html?id=${post.id}`;
				qs('#delete-btn').onclick = async () => {
					if (!confirm('Delete this post?')) return;
					try {
						await request(API.remove, { method: 'POST', body: JSON.stringify({ id: post.id }) });
						location.href = '/index.html';
					} catch (e) { alert(e.message); }
				};
			}

			// Likes and comments
			try {
				const lc = await request(API.likeCount(id));
				qs('#like-count').textContent = lc.likes;
			} catch {}
			async function refreshComments() {
				try {
					const cl = await request(API.commentList(id));
					qs('#comment-count').textContent = cl.count;
					const list = qs('#comment-list');
					list.innerHTML = (cl.comments || []).map(c => `
						<div class="comment-item">
							<div class="comment-meta">${escapeHtml(c.username)} • ${new Date(c.created_at).toLocaleString()}</div>
							<div class="comment-body">${escapeHtml(c.content)}</div>
						</div>
					`).join('');
				} catch {}
			}
			refreshComments();
			const likeBtn = qs('#like-btn');
			if (likeBtn) likeBtn.addEventListener('click', async () => {
				try {
					const res = await request(API.likeToggle, { method: 'POST', body: JSON.stringify({ post_id: Number(id) }) });
					qs('#like-count').textContent = res.likes;
					likeBtn.classList.toggle('liked', !!res.liked);
				} catch (e) { alert(e.message); }
			});
			const cform = qs('#comment-form');
			const ctext = qs('#comment-text');
			function autoGrowC() { if (!ctext) return; ctext.style.height = 'auto'; ctext.style.height = Math.min(ctext.scrollHeight, 500) + 'px'; }
			autoGrowC(); if (ctext) ctext.addEventListener('input', autoGrowC);
			if (cform) cform.addEventListener('submit', async (ev) => {
				ev.preventDefault();
				const text = ctext.value.trim();
				if (!text) return;
				try {
					await request(API.commentAdd, { method: 'POST', body: JSON.stringify({ post_id: Number(id), content: text }) });
					ctext.value = '';
					autoGrowC();
					refreshComments();
				} catch (e) { alert(e.message); }
			});

		} catch (e) {
			alert(e.message);
			location.href = '/index.html';
		}
	}

	async function loadEditor() {
		const user = await loadAuth();
		if (!user) { location.href = '/public/login.html'; return; }
		const id = getQueryParam('id');
		const titleEl = qs('#title');
		const excerptEl = qs('#excerpt');
		function autoGrow(el) {
			if (!el) return;
			el.style.height = 'auto';
			el.style.height = Math.min(el.scrollHeight, 500) + 'px';
		}
		autoGrow(excerptEl);
		if (excerptEl) excerptEl.addEventListener('input', () => autoGrow(excerptEl));
		const quill = new Quill('#quill-editor', { modules: { toolbar: '#quill-toolbar' }, theme: 'snow' });
		const previewEl = qs('#preview');
		const previewBtn = qs('#preview-btn');
		const editorGrid = qs('#editor-grid');
		const previewModal = qs('#preview-modal');
		const closePreviewBtn = qs('#close-preview');
		const previewFull = qs('#preview-full');
		const form = qs('#editor-form');
		const fileInput = qs('#image-file');
		const uploadBtn = qs('#upload-image-btn');
		const uploadStatus = qs('#upload-status');
		const uploadResult = qs('#upload-result');


		function renderPreview() {
			const html = quill.root.innerHTML;
			previewEl.innerHTML = window.DOMPurify ? DOMPurify.sanitize(html) : html;
		}

		function isLikelyMarkdown(text) {
			if (!text) return false;
			const mdHints = [
				/^\s{0,3}#{1,6} /m,
				/^\s{0,3}> /m,
				/^\s{0,3}[-*+]\s+/m,
				/^\s{0,3}\d+\.\s+/m,
				/`{3,}[\s\S]*?`{3,}/m,
				/\*\*[^\n]+\*\*/m,
				/\*[^\n]+\*/m,
				/!\[[^\]]*\]\([^\)]+\)/m,
				/\[[^\]]+\]\([^\)]+\)/m
			];
			return mdHints.some((re) => re.test(text));
		}

		quill.root.addEventListener('paste', (e) => {
			const dt = e.clipboardData || window.clipboardData;
			if (!dt) return;
			const text = dt.getData('text/plain');
			if (isLikelyMarkdown(text)) {
				e.preventDefault();
				let html = text;
				try { html = window.marked ? marked.parse(text) : text; } catch {}
				const safe = window.DOMPurify ? DOMPurify.sanitize(html) : html;
				const range = quill.getSelection(true) || { index: quill.getLength(), length: 0 };
				quill.clipboard.dangerouslyPasteHTML(range.index, safe, 'user');
				quill.setSelection(range.index + 1, 0, 'user');
				renderPreview();
			}
		});

		if (previewBtn) {
			previewBtn.addEventListener('click', () => {
				const html = quill.root.innerHTML;
				const safe = window.DOMPurify ? DOMPurify.sanitize(html) : html;
				if (previewFull) previewFull.innerHTML = safe;
				if (previewModal) previewModal.classList.remove('hidden');
			});
		}

		function closePreview() {
			if (previewModal) previewModal.classList.add('hidden');
		}
		if (closePreviewBtn) closePreviewBtn.addEventListener('click', closePreview);
		if (previewModal) {
			previewModal.addEventListener('click', (e) => {
				if (e.target === previewModal || e.target.classList.contains('modal-backdrop')) closePreview();
			});
		}
		document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePreview(); });

		if (id) {
			qs('#editor-title').textContent = 'Edit Post';
			try {
				const { post } = await request(API.get(id));
				titleEl.value = post.title;
				if (excerptEl) excerptEl.value = post.excerpt || '';
				const isHtml = /</.test(post.content || '');
				if (isHtml) {
					quill.root.innerHTML = post.content;
				} else {
					const html = window.marked ? marked.parse(post.content || '') : `<pre>${escapeHtml(post.content || '')}</pre>`;
					quill.root.innerHTML = html;
				}
				renderPreview();
				qs('#editor-title').textContent = `Edit: ${post.title}`;
			} catch (e) { alert(e.message); }
		}

		form.addEventListener('submit', async (ev) => {
			ev.preventDefault();
			const payload = { title: titleEl.value.trim(), content: quill.root.innerHTML, excerpt: (excerptEl && excerptEl.value.trim()) || '' };
			try {
				if (id) {
					await request(API.update, { method: 'POST', body: JSON.stringify(Object.assign({ id: Number(id) }, payload)) });
				} else {
					const { id: newId } = await request(API.create, { method: 'POST', body: JSON.stringify(payload) });
					if (!newId || isNaN(Number(newId))) {
						alert('Create failed: missing post id');
						location.href = '/index.html';
						return;
					}
					location.href = `/blog.html?id=${Number(newId)}`;
					return;
				}
				location.href = `/blog.html?id=${id}`;
			} catch (e) { alert(e.message); }
		});

		if (uploadBtn && fileInput) {
			uploadBtn.addEventListener('click', async () => {
				if (!fileInput.files || fileInput.files.length === 0) { alert('Choose image(s) first.'); return; }
				uploadStatus.textContent = 'Uploading...';
				uploadBtn.disabled = true;
				const files = Array.from(fileInput.files);
				const results = [];
				try {
					for (const file of files) {
						const formData = new FormData();
						formData.append('image', file);
						const res = await fetch(API.uploadImage, { method: 'POST', body: formData, credentials: 'same-origin' });
						const data = await res.json().catch(() => ({}));
						if (!res.ok) throw new Error(data.error || 'Upload failed');
						results.push({ url: data.url, name: file.name });
					}
					uploadStatus.textContent = `Uploaded ${results.length} file(s)`;
					if (uploadResult) {
						uploadResult.classList.remove('hidden');
						uploadResult.innerHTML = `
							<div class="upload-toolbar">
								<button type="button" id="insert-all-btn" class="btn">Insert all</button>
							</div>
							<div class="upload-grid">
								${results.map((r, idx) => {
									const base = (r.name || 'image').replace(/\.[^.]+$/, '').slice(0, 40);
									return `
										<div class="upload-card" data-url="${r.url}">
											<img class="upload-thumb" src="${r.url}" alt="preview" />
											<div class="row">
												<input type="text" class="input upload-alt" placeholder="Alt text" value="${base}" />
											</div>
											<div class="row">
												<button type="button" class="btn insert-one">Insert</button>
												<button type="button" class="btn btn-outline copy-one">Copy URL</button>
											</div>
										</div>
									`;
								}).join('')}
							</div>
						`;
						const insertAll = qs('#insert-all-btn');
						insertAll.onclick = () => {
							const cards = Array.from(uploadResult.querySelectorAll('.upload-card'));
							const range = quill.getSelection(true) || { index: quill.getLength(), length: 0 };
							let index = range.index;
							for (const card of cards) {
								const url = card.getAttribute('data-url');
								quill.insertEmbed(index, 'image', url, 'user');
								index += 1;
							}
							quill.setSelection(index, 0, 'user');
							renderPreview();
						};
						uploadResult.querySelectorAll('.upload-card').forEach(card => {
							const url = card.getAttribute('data-url');
							const insertBtn = card.querySelector('.insert-one');
							const copyBtn = card.querySelector('.copy-one');
							insertBtn.onclick = () => {
								const range = quill.getSelection(true) || { index: quill.getLength(), length: 0 };
								quill.insertEmbed(range.index, 'image', url, 'user');
								quill.setSelection(range.index + 1, 0, 'user');
								renderPreview();
							};
							copyBtn.onclick = async () => {
								try { await navigator.clipboard.writeText(url); uploadStatus.textContent = 'URL copied'; } catch {}
							};
						});
					}
				} catch (e) {
					alert(e.message);
					uploadStatus.textContent = 'Failed';
				} finally {
					uploadBtn.disabled = false;
				}
			});
		}
	}

	async function loadLogin() {
		await loadAuth();
		qs('#login-form').addEventListener('submit', async (ev) => {
			ev.preventDefault();
			const email = qs('#email').value.trim();
			const password = qs('#password').value;
			try {
				await request(API.login, { method: 'POST', body: JSON.stringify({ email, password }) });
				location.href = '/index.html';
			} catch (e) { alert(e.message); }
		});
	}

	async function loadRegister() {
		await loadAuth();
		const form = qs('#register-form');
		const errEl = qs('#register-error');
		form.addEventListener('submit', async (ev) => {
			ev.preventDefault();
			const username = qs('#username').value.trim();
			const email = qs('#email').value.trim();
			const password = qs('#password').value;
			try {
				await request(API.register, { method: 'POST', body: JSON.stringify({ username, email, password }) });
				location.href = '/index.html';
			} catch (e) {
				if (errEl) {
					errEl.textContent = e.message || 'Registration failed';
					errEl.classList.remove('hidden');
				}
				else { alert(e.message); }
			}
		});
	}

	function escapeHtml(str) {
		return (str || '').replace(/[&<>"]+/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[s]));
	}

	window.App = { loadHome, loadBlog, loadEditor, loadLogin, loadRegister };
})();


