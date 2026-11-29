// ============================================================
// ConnectHub – Main JavaScript (Vanilla JS, no frameworks)
// ============================================================

const BASE_URL = (() => {
  // Try to get from a PHP-injected global first; fall back to inferring it
  if (typeof window.BASE_URL !== 'undefined') return window.BASE_URL;
  const parts = window.location.pathname.split('/');
  const idx   = parts.indexOf('connecthub');
  return idx !== -1 ? window.location.origin + '/' + parts.slice(0, idx + 1).join('/') : '';
})();

// ── CSRF token (available on all protected pages) ──────────────
function getCsrfToken() {
  const hidden = document.querySelector('input[name="csrf_token"]');
  return hidden ? hidden.value : (window.CSRF_TOKEN || '');
}

// ── Toast notifications ─────────────────────────────────────────
function showToast(message, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.4s';
    setTimeout(() => toast.remove(), 400);
  }, 3500);
}

// ── Generic AJAX POST ───────────────────────────────────────────
async function ajaxPost(url, formData) {
  formData.append('csrf_token', getCsrfToken());
  const res  = await fetch(url, { method: 'POST', body: formData });
  const json = await res.json();
  return json;
}

// ── Password toggle ─────────────────────────────────────────────
document.addEventListener('click', (e) => {
  const btn = e.target.closest('.toggle-pw');
  if (!btn) return;
  const targetId = btn.dataset.target;
  const input    = document.getElementById(targetId);
  if (!input) return;
  input.type   = input.type === 'password' ? 'text' : 'password';
  btn.textContent = input.type === 'password' ? '👁' : '🙈';
});

// ── Create post: show/hide form ─────────────────────────────────
const createToggle = document.getElementById('createPostToggle');
const createForm   = document.getElementById('createPostForm');
if (createToggle && createForm) {
  createToggle.addEventListener('click', () => {
    createForm.classList.toggle('hidden');
    if (!createForm.classList.contains('hidden')) {
      createForm.querySelector('textarea')?.focus();
    }
  });
}

// ── Image preview on file select ───────────────────────────────
document.addEventListener('change', (e) => {
  const input = e.target;
  if (input.type !== 'file') return;

  // Profile pic preview (edit-profile page)
  if (input.id === 'profile_pic') {
    const preview = document.getElementById('avatarPreview');
    if (preview && input.files[0]) {
      preview.src = URL.createObjectURL(input.files[0]);
    }
    return;
  }

  // Post image preview
  if (input.id === 'postImage') {
    const container = document.getElementById('imagePreview');
    if (!container) return;
    container.innerHTML = '';
    if (input.files[0]) {
      const img = document.createElement('img');
      img.src   = URL.createObjectURL(input.files[0]);
      container.appendChild(img);
    }
  }
});

// ── Create Post (AJAX) ──────────────────────────────────────────
const createPostForm = document.getElementById('createPostForm');
if (createPostForm) {
  createPostForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn  = createPostForm.querySelector('[type="submit"]');
    btn.disabled    = true;
    btn.textContent = 'Posting…';

    try {
      const fd   = new FormData(createPostForm);
      const data = await ajaxPost(BASE_URL + '/actions/create-post.php', fd);
      if (data.success) {
        const feed = document.getElementById('feed');
        if (feed) {
          const emptyState = feed.querySelector('.empty-state');
          if (emptyState) emptyState.remove();
          feed.insertAdjacentHTML('afterbegin', data.html);
          initPostListeners(feed.querySelector(`#post-${data.post_id}`));
        }
        createPostForm.reset();
        document.getElementById('imagePreview').innerHTML = '';
        createPostForm.classList.add('hidden');
        showToast('Post created!', 'success');
      } else {
        showToast(data.message || 'Error creating post.', 'error');
      }
    } catch (err) {
      showToast('Network error. Please try again.', 'error');
    } finally {
      btn.disabled    = false;
      btn.textContent = 'Post';
    }
  });
}

// ── Like button ─────────────────────────────────────────────────
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.like-btn');
  if (!btn) return;

  const postId = btn.dataset.postId;
  btn.disabled = true;

  const fd = new FormData();
  fd.append('post_id', postId);

  try {
    const data = await ajaxPost(BASE_URL + '/actions/like-post.php', fd);
    if (data.success) {
      btn.classList.toggle('liked', data.liked);
      btn.dataset.liked = data.liked ? '1' : '0';
      btn.querySelector('.like-icon').textContent  = data.liked ? '❤️' : '🤍';
      btn.querySelector('.like-count').textContent = data.count;
    } else {
      showToast(data.message, 'error');
    }
  } catch {
    showToast('Network error.', 'error');
  } finally {
    btn.disabled = false;
  }
});

// ── Comment toggle ──────────────────────────────────────────────
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.comment-toggle-btn');
  if (!btn) return;

  const postId  = btn.dataset.postId;
  const section = document.getElementById(`comments-${postId}`);
  if (!section) return;

  const isHidden = section.classList.toggle('hidden');
  if (!isHidden) {
    // Load comments
    await loadComments(postId, section);
  }
});

async function loadComments(postId, section) {
  const list = section.querySelector(`.comments-list`);
  if (!list) return;
  list.innerHTML = '<p class="text-muted" style="padding:8px">Loading…</p>';

  const fd = new FormData();
  fd.append('post_id', postId);
  fd.append('action',  'fetch');

  try {
    const data = await ajaxPost(BASE_URL + '/actions/comment.php', fd);
    list.innerHTML = data.html || '';
  } catch {
    list.innerHTML = '<p class="text-muted">Could not load comments.</p>';
  }
}

// ── Add comment ─────────────────────────────────────────────────
document.addEventListener('submit', async (e) => {
  const form = e.target.closest('.comment-form');
  if (!form) return;
  e.preventDefault();

  const postId = form.dataset.postId;
  const input  = form.querySelector('.comment-input');
  const body   = input.value.trim();
  if (!body) return;

  const submitBtn     = form.querySelector('[type="submit"]');
  submitBtn.disabled  = true;

  const fd = new FormData(form);
  fd.append('post_id', postId);
  fd.append('action',  'add');
  fd.append('body',    body);

  try {
    const data = await ajaxPost(BASE_URL + '/actions/comment.php', fd);
    if (data.success) {
      input.value = '';
      const section = document.getElementById(`comments-${postId}`);
      if (section) await loadComments(postId, section);

      // Update comment count on button
      const toggleBtn = document.querySelector(`.comment-toggle-btn[data-post-id="${postId}"]`);
      if (toggleBtn) {
        const countEl = toggleBtn.querySelector('.comment-count');
        if (countEl) countEl.textContent = data.count;
      }
    } else {
      showToast(data.message, 'error');
    }
  } catch {
    showToast('Network error.', 'error');
  } finally {
    submitBtn.disabled = false;
  }
});

// ── Delete comment ──────────────────────────────────────────────
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.delete-comment-btn');
  if (!btn) return;

  if (!confirm('Delete this comment?')) return;

  const commentId = btn.dataset.commentId;
  const commentEl = document.getElementById(`comment-${commentId}`);
  const section   = commentEl?.closest('.comments-section');
  const postId    = section?.id.replace('comments-', '');

  const fd = new FormData();
  fd.append('comment_id', commentId);
  fd.append('action',     'delete');
  fd.append('post_id',    postId || 0);

  try {
    const data = await ajaxPost(BASE_URL + '/actions/comment.php', fd);
    if (data.success) {
      commentEl?.remove();
      const toggleBtn = document.querySelector(`.comment-toggle-btn[data-post-id="${postId}"]`);
      if (toggleBtn) {
        const countEl = toggleBtn.querySelector('.comment-count');
        if (countEl) countEl.textContent = data.count;
      }
      showToast('Comment deleted.', 'success');
    } else {
      showToast(data.message, 'error');
    }
  } catch {
    showToast('Network error.', 'error');
  }
});

// ── Delete post ─────────────────────────────────────────────────
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.delete-post-btn');
  if (!btn) return;

  if (!confirm('Delete this post permanently?')) return;

  const postId  = btn.dataset.postId;
  const postEl  = document.getElementById(`post-${postId}`);

  const fd = new FormData();
  fd.append('post_id', postId);

  try {
    const data = await ajaxPost(BASE_URL + '/actions/delete-post.php', fd);
    if (data.success) {
      postEl?.remove();
      showToast('Post deleted.', 'success');
    } else {
      showToast(data.message, 'error');
    }
  } catch {
    showToast('Network error.', 'error');
  }
});

// ── Post menu (⋯ button) ────────────────────────────────────────
document.addEventListener('click', (e) => {
  // Toggle the specific menu
  const menuBtn = e.target.closest('.post-menu-btn');
  if (menuBtn) {
    const menu = menuBtn.nextElementSibling;
    document.querySelectorAll('.post-menu:not(.hidden)').forEach(m => {
      if (m !== menu) m.classList.add('hidden');
    });
    menu?.classList.toggle('hidden');
    return;
  }
  // Close all menus when clicking elsewhere
  if (!e.target.closest('.post-menu-wrapper')) {
    document.querySelectorAll('.post-menu').forEach(m => m.classList.add('hidden'));
  }
});

// ── Follow / Unfollow buttons ───────────────────────────────────
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.btn-follow');
  if (!btn) return;

  const userId = btn.dataset.userId;
  const action = btn.dataset.action || 'follow';
  btn.disabled = true;

  const fd = new FormData();
  fd.append('user_id', userId);
  fd.append('action',  action);

  try {
    const data = await ajaxPost(BASE_URL + '/actions/follow.php', fd);
    if (data.success) {
      const isNowFollowing = data.following;
      btn.textContent     = isNowFollowing ? 'Unfollow' : 'Follow';
      btn.dataset.action  = isNowFollowing ? 'unfollow' : 'follow';
      btn.className = btn.className.replace(/btn-primary|btn-secondary/g, '').trim();
      btn.classList.add(isNowFollowing ? 'btn-secondary' : 'btn-primary');

      // Update follower count on profile page if visible
      const followerEl = document.getElementById('follower-count');
      if (followerEl) followerEl.textContent = data.follower_count;

      showToast(isNowFollowing ? 'Following!' : 'Unfollowed.', 'success');
    } else {
      showToast(data.message, 'error');
    }
  } catch {
    showToast('Network error.', 'error');
  } finally {
    btn.disabled = false;
  }
});

// ── Profile page tabs (Grid / Feed) ────────────────────────────
const tabBtns  = document.querySelectorAll('.tab-btn');
const gridView = document.getElementById('posts-grid');
const feedView = document.getElementById('posts-feed');
tabBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    tabBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const view = btn.dataset.view;
    if (gridView) gridView.classList.toggle('hidden', view !== 'grid');
    if (feedView) feedView.classList.toggle('hidden', view !== 'feed');
  });
});

// ── Followers / Following modal ─────────────────────────────────
document.addEventListener('click', async (e) => {
  const triggerBtn = e.target.closest('.stat-btn');
  if (!triggerBtn) return;

  const modalId = triggerBtn.dataset.modal;
  const modal   = document.getElementById(modalId);
  if (!modal) return;

  modal.classList.remove('hidden');

  const type   = modalId === 'followers-modal' ? 'followers' : 'following';
  const userId = typeof PROFILE_ID !== 'undefined' ? PROFILE_ID : null;
  if (!userId) return;

  const bodyEl = modal.querySelector('.modal-body');
  bodyEl.innerHTML = '<p class="text-muted" style="padding:8px">Loading…</p>';

  try {
    const res  = await fetch(`${BASE_URL}/actions/get-users.php?type=${type}&user_id=${userId}`);
    const data = await res.json();
    bodyEl.innerHTML = data.html || '<p class="text-muted">None.</p>';
  } catch {
    bodyEl.innerHTML = '<p class="text-muted">Could not load list.</p>';
  }
});

// Close modal
document.addEventListener('click', (e) => {
  const closeBtn = e.target.closest('.modal-close');
  if (closeBtn) {
    document.getElementById(closeBtn.dataset.modal)?.classList.add('hidden');
    return;
  }
  // Click on overlay
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.add('hidden');
  }
});

// ── Mobile hamburger sidebar drawer ────────────────────────────
const hamburger = document.getElementById('hamburgerBtn');
if (hamburger) {
  hamburger.addEventListener('click', () => {
    let sidebar  = document.querySelector('.sidebar');
    let backdrop = document.querySelector('.sidebar-backdrop');

    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'sidebar-backdrop hidden';
      document.body.appendChild(backdrop);
    }

    if (!sidebar) return;
    sidebar.classList.toggle('mobile-open');
    backdrop.classList.toggle('hidden');

    backdrop.addEventListener('click', () => {
      sidebar.classList.remove('mobile-open');
      backdrop.classList.add('hidden');
    });
  });
}

// ── Bio character counter ───────────────────────────────────────
const bioTextarea = document.getElementById('bio');
const bioCount    = document.getElementById('bio-count');
if (bioTextarea && bioCount) {
  bioTextarea.addEventListener('input', () => {
    bioCount.textContent = bioTextarea.value.length;
  });
}

// ── Helper: attach listeners to dynamically injected post cards ─
function initPostListeners(postEl) {
  // Nothing extra needed – event delegation handles everything
}
