/**
 * The doctor's stories and videos on the patient side.
 *
 * Stories: a full-screen viewer like WhatsApp (one after another, a photo shows for its
 * set time, a video for its length). Opening a story counts a view; the patient can like it.
 * Videos: watching 10 seconds (or to the end) counts a view once; the patient can like it.
 * Patients only like: no comments, no share.
 */
import { api } from './apiService.js';

const viewedStories = new Set();
const viewedVideos = new Set();
const MIN_WATCH_SECONDS = 5; // ClinicVideoService::MIN_WATCH_SECONDS_FOR_VIEW

function readJson(id) {
    try {
        return JSON.parse(document.getElementById(id)?.textContent || 'null');
    } catch {
        return null;
    }
}

function setLikeButton(btn, liked, count) {
    if (!btn) return;
    btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
    const icon = btn.querySelector('[data-like-icon]');
    if (icon) {
        icon.style.fontVariationSettings = liked ? "'FILL' 1" : "'FILL' 0";
        icon.classList.toggle('text-rose-500', liked);
    }
    const counter = btn.querySelector('[data-like-count]');
    if (counter && typeof count === 'number') counter.textContent = String(count);
}

async function toggleLike(kind, id) {
    const endpoint = kind === 'story' ? `/v1/patient/stories/${id}/like` : `/v1/patient/clinic-videos/${id}/like`;
    const res = await api.post(endpoint);
    const data = res?.data ?? res;
    return { liked: Boolean(data?.is_liked), count: Number(data?.likes_count ?? 0) };
}

export function initStoriesViewer() {
    const stories = readJson('clinic-stories-data');
    const viewer = document.getElementById('story-viewer');
    if (!Array.isArray(stories) || stories.length === 0 || !viewer) return;

    const bars = viewer.querySelector('[data-story-bars]');
    const img = viewer.querySelector('[data-story-image]');
    const video = viewer.querySelector('[data-story-video]');
    const title = viewer.querySelector('[data-story-title]');
    const posted = viewer.querySelector('[data-story-posted]');
    const likeBtn = viewer.querySelector('[data-story-like]');
    let index = 0;
    let timer = null;

    bars.innerHTML = stories.map((_, i) => `<div class="flex-1 h-1 rounded-full bg-white/30 overflow-hidden"><div data-bar="${i}" class="h-full bg-white" style="width:0%"></div></div>`).join('');

    function stop() {
        if (timer) clearInterval(timer);
        timer = null;
        video.pause();
        video.onended = null;
        video.ontimeupdate = null;
    }

    function fill(i, pct) {
        const el = bars.querySelector(`[data-bar="${i}"]`);
        if (el) el.style.width = `${pct}%`;
    }

    function markViewed(story) {
        story.is_viewed = true;
        document.querySelector(`[data-story-ring="${story.id}"]`)?.classList.add('is-viewed');
        if (viewedStories.has(story.id)) return;
        viewedStories.add(story.id);
        api.post(`/v1/patient/stories/${story.id}/view`).catch(() => {});
    }

    function show(i) {
        stop();
        if (i < 0) i = 0;
        if (i >= stories.length) return close();
        index = i;
        const story = stories[i];
        stories.forEach((_, j) => fill(j, j < i ? 100 : 0));
        title.textContent = story.title || '';
        posted.textContent = story.posted || '';
        setLikeButton(likeBtn, story.is_liked, story.likes);
        markViewed(story);

        if (story.media_type === 'image') {
            video.classList.add('hidden');
            video.removeAttribute('src');
            img.src = story.url;
            img.classList.remove('hidden');
            const total = Math.max(1, story.duration) * 1000;
            const start = Date.now();
            timer = setInterval(() => {
                const pct = Math.min(100, ((Date.now() - start) / total) * 100);
                fill(i, pct);
                if (pct >= 100) show(index + 1);
            }, 100);
        } else {
            img.classList.add('hidden');
            img.removeAttribute('src');
            video.classList.remove('hidden');
            video.src = story.url;
            video.currentTime = 0;
            video.ontimeupdate = () => { if (video.duration > 0) fill(i, (video.currentTime / video.duration) * 100); };
            video.onended = () => show(index + 1);
            video.play().catch(() => {});
        }
    }

    function open(i = 0) {
        viewer.classList.remove('hidden');
        viewer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        show(i);
    }

    function close() {
        stop();
        viewer.classList.add('hidden');
        viewer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        img.removeAttribute('src');
        video.removeAttribute('src');
    }

    viewer.querySelector('[data-story-close]')?.addEventListener('click', close);
    // The zones use logical start/end, so in Arabic the right side goes back.
    viewer.querySelector('[data-story-zone="start"]')?.addEventListener('click', () => show(index - 1));
    viewer.querySelector('[data-story-zone="end"]')?.addEventListener('click', () => show(index + 1));
    likeBtn?.addEventListener('click', async (e) => {
        e.stopPropagation();
        const story = stories[index];
        const before = { liked: story.is_liked, count: story.likes };
        story.is_liked = !story.is_liked;
        story.likes = Math.max(0, story.likes + (story.is_liked ? 1 : -1));
        setLikeButton(likeBtn, story.is_liked, story.likes);
        try {
            const r = await toggleLike('story', story.id);
            story.is_liked = r.liked;
            story.likes = r.count;
        } catch {
            story.is_liked = before.liked;
            story.likes = before.count;
        }
        if (stories[index] === story) setLikeButton(likeBtn, story.is_liked, story.likes);
    });

    document.querySelectorAll('[data-story-open]').forEach((el) => {
        el.addEventListener('click', () => open(Number(el.dataset.storyOpen) || 0));
    });

    // Opened from a "new story" notification: start at the first story not seen yet.
    if (new URLSearchParams(window.location.search).get('stories') === '1') {
        const firstNew = stories.findIndex((s) => !s.is_viewed);
        open(firstNew >= 0 ? firstNew : 0);
    }
}

export function initVideoLikesAndViews(root = document) {
    // The server counts a view after MIN_WATCH_SECONDS of watching (or a finished video),
    // so report the watched seconds once the patient gets there.
    root.querySelectorAll('video[data-video-id]').forEach((video) => {
        const report = (seconds, completed = false) => {
            const id = Number(video.dataset.videoId);
            if (!id || viewedVideos.has(id)) return;
            viewedVideos.add(id);
            api.post(`/v1/patient/clinic-videos/${id}/view`, { seconds_watched: Math.max(1, Math.round(seconds)), completed }).catch(() => {});
        };
        video.addEventListener('timeupdate', () => {
            if (video.currentTime >= MIN_WATCH_SECONDS) report(video.currentTime);
        });
        // A video shorter than MIN_WATCH_SECONDS counts once it is watched to the end.
        video.addEventListener('ended', () => report(video.duration || video.currentTime, true));
    });

    root.querySelectorAll('[data-video-like]').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            const id = Number(btn.dataset.videoLike);
            const liked = btn.getAttribute('aria-pressed') !== 'true';
            const counter = btn.querySelector('[data-like-count]');
            const before = Number(counter?.textContent || 0);
            setLikeButton(btn, liked, Math.max(0, before + (liked ? 1 : -1)));
            try {
                const r = await toggleLike('video', id);
                setLikeButton(btn, r.liked, r.count);
            } catch {
                setLikeButton(btn, !liked, before);
            }
        });
    });
}
