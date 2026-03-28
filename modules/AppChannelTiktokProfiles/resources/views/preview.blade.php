<div class="mb-2 small text-muted">
    {{ __("Preview of how your content will appear on TikTok") }}
</div>

<div class="tt-preview rounded overflow-hidden position-relative">
    <div class="tt-preview__stage position-relative cpv-media-stage">
        <div class="tt-preview__placeholder position-absolute top-0 start-0 w-100 hp-100"></div>
        <div class="cpv-img cpv-video-preview-live cpv-single-media position-absolute top-0 start-0 w-100 hp-100 overflow-hidden tt-preview__media"></div>

        <div class="tt-preview__actions position-absolute end-0 bottom-0">
            <div class="tt-preview__author mb-3">
                <img src="{{ theme_public_asset('img/default.png') }}" class="cpv-avatar" alt="TikTok avatar">
                <button type="button" class="tt-preview__follow">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>

            <div class="tt-preview__action">
                <div class="tt-preview__icon"><i class="fa-solid fa-heart"></i></div>
                <div class="tt-preview__count">2M</div>
            </div>

            <div class="tt-preview__action">
                <div class="tt-preview__icon"><i class="fa-solid fa-comment-dots"></i></div>
                <div class="tt-preview__count">7,789</div>
            </div>

            <div class="tt-preview__action">
                <div class="tt-preview__icon"><i class="fa-solid fa-bookmark"></i></div>
                <div class="tt-preview__count">78.7K</div>
            </div>

            <div class="tt-preview__action">
                <div class="tt-preview__icon"><i class="fa-solid fa-share"></i></div>
                <div class="tt-preview__count">313.4K</div>
            </div>

            <div class="tt-preview__music">
                <i class="fa-solid fa-compact-disc"></i>
            </div>
        </div>

        <div class="tt-preview__info position-absolute start-0 bottom-0">
            <div class="tt-preview__name cpv-name">{{ __("your_username") }}</div>
            <div class="tt-preview__hashtags cpv-text">#viral #fyp #stackposts</div>
            <div class="tt-preview__sound">
                <i class="fa-solid fa-music"></i>
                <span>{{ __('Original sound') }}</span>
            </div>
        </div>

        <div class="tt-preview__fallback position-absolute top-50 start-50 translate-middle cpv-media-fallback">
            <div class="tt-preview__play">
                <i class="fa-solid fa-play"></i>
            </div>
        </div>
    </div>

    <div class="tt-preview__nav">
        <div class="tt-preview__nav-item"><i class="fa-regular fa-house"></i></div>
        <div class="tt-preview__nav-item"><i class="fa-regular fa-compass"></i></div>
        <div class="tt-preview__nav-post"><i class="fa-solid fa-plus"></i></div>
        <div class="tt-preview__nav-item"><i class="fa-regular fa-message"></i></div>
        <div class="tt-preview__nav-item"><i class="fa-regular fa-user"></i></div>
    </div>
</div>

<style>
    .tt-preview {
        width: 320px;
        max-width: 100%;
        margin: 0 auto;
        background: #111111;
        color: #ffffff;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.24);
    }

    .tt-preview__stage {
        height: 580px;
        background:
            radial-gradient(circle at top left, rgba(255, 138, 76, 0.22), transparent 32%),
            radial-gradient(circle at bottom right, rgba(44, 191, 255, 0.18), transparent 28%),
            linear-gradient(180deg, #2a2a2a 0%, #161616 38%, #0d0d0d 100%);
    }

    .tt-preview__placeholder {
        background:
            linear-gradient(180deg, rgba(0, 0, 0, 0.12) 0%, rgba(0, 0, 0, 0.36) 100%),
            linear-gradient(135deg, #3a312c 0%, #201d1a 42%, #121212 100%);
        z-index: 1;
    }

    .tt-preview__media {
        z-index: 2;
    }

    .tt-preview__media img,
    .tt-preview__media video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .tt-preview__top {
        z-index: 4;
        padding: 18px 18px 0;
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.52) 0%, rgba(0, 0, 0, 0) 100%);
    }

    .tt-preview__chip {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.14);
        backdrop-filter: blur(8px);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        margin-bottom: 12px;
    }

    .tt-preview__title {
        max-width: 220px;
        font-size: 18px;
        line-height: 1.28;
        font-weight: 700;
        text-shadow: 0 2px 14px rgba(0, 0, 0, 0.38);
    }

    .tt-preview__actions {
        z-index: 5;
        right: 14px;
        bottom: 18px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
        padding: 0 5px 5px 0;
    }

    .tt-preview__author {
        position: relative;
        width: 52px;
        height: 52px;
    }

    .tt-preview__author .cpv-avatar {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        border: 2px solid rgba(255, 255, 255, 0.88);
        object-fit: cover;
        background: #ffffff;
    }

    .tt-preview__follow {
        position: absolute;
        left: 50%;
        bottom: -8px;
        transform: translateX(-50%);
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 50%;
        background: #ff3355;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
    }

    .tt-preview__action {
        text-align: center;
    }

    .tt-preview__icon {
        width: 44px;
        height: 44px;
        margin: 0 auto 6px;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.24);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .tt-preview__count {
        font-size: 11px;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.92);
    }

    .tt-preview__music {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: linear-gradient(135deg, #222222 0%, #000000 100%);
        border: 2px solid rgba(255, 255, 255, 0.14);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    .tt-preview__info {
        z-index: 4;
        left: 0;
        right: 82px;
        bottom: 0;
        padding: 0 18px 18px;
        background: linear-gradient(180deg, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.64) 38%, rgba(0, 0, 0, 0.82) 100%);
    }

    .tt-preview__name {
        font-size: 14px;
        font-weight: 800;
        margin-bottom: 8px;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.45);
    }

    .tt-preview__hashtags {
        font-size: 12px;
        line-height: 1.45;
        color: rgba(255, 255, 255, 0.94);
        margin-bottom: 8px;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.45);
    }

    .tt-preview__sound {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        max-width: 100%;
        font-size: 12px;
        color: rgba(255, 255, 255, 0.96);
        padding: 0;
        border-radius: 0;
        background: transparent;
        backdrop-filter: none;
    }

    .tt-preview__fallback {
        z-index: 3;
    }

    .tt-preview__play {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.9);
        color: #24345a;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.25);
    }

    .cpv-media-stage.has-media .tt-preview__fallback {
        display: none;
    }

    .tt-preview__nav {
        height: 52px;
        background: #0b0b0b;
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        align-items: center;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }

    .tt-preview__nav-item,
    .tt-preview__nav-post {
        display: flex;
        align-items: center;
        justify-content: center;
        color: rgba(255, 255, 255, 0.88);
        font-size: 18px;
    }

    .tt-preview__nav-post {
        justify-self: center;
        width: 40px;
        height: 28px;
        border-radius: 10px;
        background: linear-gradient(90deg, #2fd6ff 0%, #ffffff 48%, #ff4d74 100%);
        color: #101010;
        font-size: 15px;
        font-weight: 700;
    }
</style>
