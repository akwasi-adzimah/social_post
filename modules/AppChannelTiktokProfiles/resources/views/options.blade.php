<div class="mb-3">
    <div class="card shadow-none b-r-6" id="tt_options_card">
        <div class="card-header px-3">
            <div class="fs-12 fw-6 text-gray-700">{{ __("TikTok") }}</div>
        </div>

        <div class="card-body px-3">
            <div class="alert alert-light border mb-3" id="tt_creator_box">
                <div class="d-flex align-items-center gap-12">
                    <img src="{{ theme_public_asset('img/default.png') }}" alt="TikTok creator" class="rounded-circle border" id="tt_creator_avatar" width="44" height="44">
                    <div>
                        <div class="fw-6 text-gray-900" id="tt_creator_nickname">{{ __('Select a TikTok profile') }}</div>
                        <div class="fs-12 text-gray-600" id="tt_creator_username">{{ __('Latest creator info will load automatically.') }}</div>
                    </div>
                </div>
                <div class="fs-12 text-gray-600 mt-2" id="tt_creator_meta"></div>
                <div class="fs-12 text-danger mt-2 d-none" id="tt_creator_error"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('Privacy') }}</label>
                <select class="form-select" name="options[tt_privacy]" id="tt_privacy">
                    <option value="">{{ __('Select privacy') }}</option>
                </select>
                <div class="form-text" id="tt_privacy_help">{{ __('You must manually select a privacy option.') }}</div>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('Interaction Settings') }}</label>

                <div class="form-check" id="tt_comment_wrap">
                    <input class="form-check-input" type="checkbox" name="options[tt_allow_comment]" value="1" id="tt_allow_comment">
                    <label class="form-check-label" for="tt_allow_comment">{{ __('Allow Comment') }}</label>
                </div>

                <div class="form-check" id="tt_duet_wrap">
                    <input class="form-check-input" type="checkbox" name="options[tt_allow_duet]" value="1" id="tt_allow_duet">
                    <label class="form-check-label" for="tt_allow_duet">{{ __('Allow Duet') }}</label>
                </div>

                <div class="form-check" id="tt_stitch_wrap">
                    <input class="form-check-input" type="checkbox" name="options[tt_allow_stitch]" value="1" id="tt_allow_stitch">
                    <label class="form-check-label" for="tt_allow_stitch">{{ __('Allow Stitch') }}</label>
                </div>

                <div class="form-text" id="tt_interaction_help">{{ __('None are selected by default. Users must enable them manually.') }}</div>
            </div>

            <div class="mb-3">
                <input type="hidden" name="options[tt_commercial_content]" value="0">
                <label class="form-label">{{ __('Commercial Content Disclosure') }}</label>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="options[tt_commercial_content]" value="1" id="tt_commercial_toggle">
                    <label class="form-check-label" for="tt_commercial_toggle">
                        {{ __('This content promotes yourself, a brand, product or service') }}
                    </label>
                </div>

                <div id="tt_commercial_options" class="mt-2 d-none">
                    <div class="d-flex align-items-start">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="options[tt_your_brand]" value="1" id="tt_your_brand">
                        </div>
                        <div class="ms-2">
                            <label class="form-check-label d-block mb-0" for="tt_your_brand">{{ __('Your Brand') }}</label>
                            <div class="form-text mt-1">{{ __("Your photo/video will be labeled as 'Promotional content'.") }}</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start mt-2">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="options[tt_branded_content]" value="1" id="tt_branded_content">
                        </div>
                        <div class="ms-2">
                            <label class="form-check-label d-block mb-0" for="tt_branded_content">{{ __('Branded Content') }}</label>
                            <div class="form-text mt-1">{{ __("Your photo/video will be labeled as 'Paid partnership'.") }}</div>
                        </div>
                    </div>

                    <div class="form-text text-danger d-none mt-2" id="tt_brand_error">
                        {{ __('You need to indicate if your content promotes yourself, a third party, or both.') }}
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="options[tt_consent]" value="1" id="tt_consent">
                    <label class="form-check-label" for="tt_consent" id="tt_consent_label">
                        {{ __("By posting, you agree to TikTok's Music Usage Confirmation.") }}
                    </label>
                </div>
            </div>

            <div class="alert alert-warning small mb-0">
                <div>{{ __('Do not add promotional watermarks, logos, links, or branding to media posted to TikTok.') }}</div>
                <div class="mt-1" id="tt_duration_notice">{{ __('Published content may take a few minutes to process and appear on TikTok.') }}</div>
            </div>
        </div>
    </div>
</div>

<script>
    (function ($) {
        if (window.TikTokComposerPolicy) {
            window.TikTokComposerPolicy.init();
            return;
        }

        var PRIVACY_LABELS = {
            PUBLIC_TO_EVERYONE: @json(__('Everyone')),
            MUTUAL_FOLLOW_FRIENDS: @json(__('Friends')),
            FOLLOWER_OF_CREATOR: @json(__('Followers')),
            SELF_ONLY: @json(__('Only me'))
        };

        var state = {
            profiles: [],
            loading: false
        };

        var selectors = {
            privacy: '#tt_privacy',
            comment: '#tt_allow_comment',
            duet: '#tt_allow_duet',
            stitch: '#tt_allow_stitch',
            commercial: '#tt_commercial_toggle',
            yourBrand: '#tt_your_brand',
            branded: '#tt_branded_content',
            consentLabel: '#tt_consent_label',
            creatorAvatar: '#tt_creator_avatar',
            creatorNickname: '#tt_creator_nickname',
            creatorUsername: '#tt_creator_username',
            creatorMeta: '#tt_creator_meta',
            creatorError: '#tt_creator_error',
            privacyHelp: '#tt_privacy_help',
            interactionHelp: '#tt_interaction_help',
            durationNotice: '#tt_duration_notice',
            brandError: '#tt_brand_error',
            commercialOptions: '#tt_commercial_options',
            postButtons: '.btnPostNow, .btnSchedulePost, .btnSaveDraft'
        };

        function getTeamId() {
            var match = window.location.search.match(/[?&]team_id=([^&]+)/);
            return match ? decodeURIComponent(match[1]) : '';
        }

        function getSelectedTikTokAccounts() {
            return $('.am-choice-body .am-choice-item').filter(function () {
                return $(this).data('social-network') === 'tiktok' && $(this).find('.checkbox-item').is(':checked');
            }).map(function () {
                return $(this).find('.checkbox-item').val();
            }).get();
        }

        function getCurrentPostType() {
            var checked = $('[name="type"]:checked').val();
            return checked || $('.preview-post-type').val() || 'text';
        }

        function getSelectedMediaType() {
            var mediaItem;
            var previewItem;

            if (getCurrentPostType() !== 'media') {
                return 'none';
            }

            mediaItem = $('.file-selected-media .items .file-item').first();
            if (mediaItem.length) {
                return mediaItem.data('type') || 'image';
            }

            previewItem = $('.preview-list-medias img, .preview-list-medias video').first();
            if (previewItem.length && previewItem.is('video')) {
                return 'video';
            }

            return previewItem.length ? 'image' : 'none';
        }

        function getFallbackPrivacyOption(options) {
            var i;
            for (i = 0; i < options.length; i++) {
                if (options[i] !== 'SELF_ONLY') {
                    return options[i];
                }
            }
            return '';
        }

        function aggregateProfiles(profiles) {
            var base = {
                privacyOptions: [],
                commentDisabled: false,
                duetDisabled: false,
                stitchDisabled: false,
                maxDuration: 0,
                canPost: true
            };

            if (!profiles.length) {
                return base;
            }

            base.privacyOptions = profiles[0].privacy_level_options || [];
            base.maxDuration = profiles[0].max_video_post_duration_sec || 0;

            $.each(profiles, function (index, profile) {
                var options = profile.privacy_level_options || [];
                var duration = parseInt(profile.max_video_post_duration_sec || 0, 10);

                if (index > 0) {
                    base.privacyOptions = $.grep(base.privacyOptions, function (item) {
                        return $.inArray(item, options) !== -1;
                    });
                }

                base.commentDisabled = base.commentDisabled || !!profile.comment_disabled;
                base.duetDisabled = base.duetDisabled || !!profile.duet_disabled;
                base.stitchDisabled = base.stitchDisabled || !!profile.stitch_disabled;
                base.canPost = base.canPost && !!profile.can_post;

                if (duration > 0) {
                    base.maxDuration = base.maxDuration > 0 ? Math.min(base.maxDuration, duration) : duration;
                }
            });

            return base;
        }

        function setCheckboxState(selector, disabled, helpText) {
            var $el = $(selector);
            $el.prop('disabled', disabled);

            if (disabled) {
                $el.prop('checked', false);
            }

            if (helpText) {
                $el.attr('title', helpText);
            } else {
                $el.removeAttr('title');
            }
        }

        function renderPrivacyOptions(summary) {
            var $privacy = $(selectors.privacy);
            var currentValue = $privacy.val();
            var brandedSelected = $(selectors.branded).is(':checked');
            var options = summary.privacyOptions || [];

            $privacy.html('<option value="">' + @json(__('Select privacy')) + '</option>');

            $.each(options, function (_, value) {
                var isPrivate = value === 'SELF_ONLY';
                var disabled = brandedSelected && isPrivate;
                var attrs = disabled ? ' disabled title="' + @json(__('Branded content visibility cannot be set to private.')) + '"' : '';
                $privacy.append('<option value="' + value + '"' + attrs + '>' + (PRIVACY_LABELS[value] || value) + '</option>');
            });

            if ($.inArray(currentValue, options) !== -1 && !(brandedSelected && currentValue === 'SELF_ONLY')) {
                $privacy.val(currentValue);
            } else {
                $privacy.val('');
            }
        }

        function syncPrivacyWithCommercialRule(summary) {
            var $privacy = $(selectors.privacy);
            var brandedSelected = $(selectors.branded).is(':checked');
            var currentValue = $privacy.val();
            var fallback = getFallbackPrivacyOption(summary.privacyOptions || []);

            if (brandedSelected && currentValue === 'SELF_ONLY') {
                if (fallback) {
                    $privacy.val(fallback);
                    Main.showNotify('', @json(__('Branded content visibility cannot be private. Privacy was updated automatically.')), 2);
                } else {
                    $privacy.val('');
                }
            }

            $(selectors.privacyHelp).text(
                brandedSelected
                    ? @json(__('Branded content can only be posted with public or friends visibility.'))
                    : @json(__('You must manually select a privacy option.'))
            );
        }

        function syncInteractionAvailability(summary) {
            var mediaType = getSelectedMediaType();
            var photoPost = mediaType === 'image';
            var videoPost = mediaType === 'video';

            $('#tt_duet_wrap, #tt_stitch_wrap').toggleClass('d-none', !videoPost);

            setCheckboxState(selectors.comment, summary.commentDisabled, summary.commentDisabled ? @json(__('Comments are disabled in this creator\'s TikTok settings.')) : '');
            setCheckboxState(selectors.duet, photoPost || summary.duetDisabled || !videoPost, summary.duetDisabled ? @json(__('Duet is disabled in this creator\'s TikTok settings.')) : '');
            setCheckboxState(selectors.stitch, photoPost || summary.stitchDisabled || !videoPost, summary.stitchDisabled ? @json(__('Stitch is disabled in this creator\'s TikTok settings.')) : '');

            $(selectors.interactionHelp).text(
                photoPost
                    ? @json(__('Duet and Stitch are only available for video posts.'))
                    : @json(__('None are selected by default. Users must enable them manually.'))
            );
        }

        function syncConsentLabel() {
            var commercialEnabled = $(selectors.commercial).is(':checked');
            var brandedSelected = $(selectors.branded).is(':checked');

            $(selectors.consentLabel).text(
                commercialEnabled && brandedSelected
                    ? @json(__("By posting, you agree to TikTok's Branded Content Policy and Music Usage Confirmation."))
                    : @json(__("By posting, you agree to TikTok's Music Usage Confirmation."))
            );
        }

        function syncCommercialState(summary) {
            var commercialEnabled = $(selectors.commercial).is(':checked');
            var yourBrand = $(selectors.yourBrand).is(':checked');
            var brandedContent = $(selectors.branded).is(':checked');
            var selectionMissing = commercialEnabled && !yourBrand && !brandedContent;

            if (!commercialEnabled) {
                $(selectors.yourBrand).prop('checked', false);
                $(selectors.branded).prop('checked', false);
            }

            $(selectors.commercialOptions).toggleClass('d-none', !commercialEnabled);
            $(selectors.brandError).toggleClass('d-none', !selectionMissing);

            renderPrivacyOptions(summary);
            syncPrivacyWithCommercialRule(summary);
            syncConsentLabel();
        }

        function syncPublishAvailability(summary) {
            var hasTikTokAccount = getSelectedTikTokAccounts().length > 0;
            var privacySelected;
            var commercialEnabled;
            var yourBrand;
            var brandedContent;
            var commercialValid;
            var creatorValid;
            var disabled;

            if (!hasTikTokAccount) {
                $(selectors.postButtons).prop('disabled', false);
                return;
            }

            privacySelected = !!$(selectors.privacy).val();
            commercialEnabled = $(selectors.commercial).is(':checked');
            yourBrand = $(selectors.yourBrand).is(':checked');
            brandedContent = $(selectors.branded).is(':checked');
            commercialValid = !commercialEnabled || yourBrand || brandedContent;
            creatorValid = state.profiles.length > 0 && summary.canPost;
            disabled = !privacySelected || !commercialValid || !creatorValid || state.loading;

            $(selectors.postButtons).prop('disabled', disabled);
        }

        function renderState() {
            var summary = aggregateProfiles(state.profiles);
            var nicknames = $.map(state.profiles, function (profile) {
                return profile.nickname || profile.name;
            });
            var firstProfile;
            var meta = [];

            if (!state.profiles.length) {
                $(selectors.creatorAvatar).attr('src', @json(theme_public_asset('img/default.png')));
                $(selectors.creatorNickname).text(@json(__('Select a TikTok profile')));
                $(selectors.creatorUsername).text(@json(__('Latest creator info will load automatically.')));
                $(selectors.creatorMeta).text('');
                renderPrivacyOptions(summary);
                syncInteractionAvailability(summary);
                syncCommercialState(summary);
                syncPublishAvailability(summary);
                return;
            }

            firstProfile = state.profiles[0];

            if (nicknames.length === 1) {
                $(selectors.creatorNickname).text(firstProfile.nickname || firstProfile.name);
                $(selectors.creatorUsername).text(firstProfile.username ? '@' + firstProfile.username : firstProfile.name);
            } else {
                $(selectors.creatorNickname).text(@json(__('Selected TikTok creators')) + ': ' + nicknames.join(', '));
                $(selectors.creatorUsername).text(@json(__('Latest creator info has been merged across selected profiles.')));
            }

            $(selectors.creatorAvatar).attr('src', firstProfile.avatar || @json(theme_public_asset('img/default.png')));

            if (summary.maxDuration > 0) {
                meta.push(@json(__('Max video duration')) + ': ' + summary.maxDuration + 's');
                $(selectors.durationNotice).text(@json(__('Published content may take a few minutes to process and appear on TikTok.')) + ' ' + @json(__('Videos must stay within the allowed creator duration limit.')));
            } else {
                $(selectors.durationNotice).text(@json(__('Published content may take a few minutes to process and appear on TikTok.')));
            }

            if (!summary.canPost) {
                meta.push(@json(__('Posting is temporarily unavailable for at least one selected TikTok profile.')));
            }

            $(selectors.creatorMeta).text(meta.join(' - '));

            renderPrivacyOptions(summary);
            syncInteractionAvailability(summary);
            syncCommercialState(summary);
            syncPublishAvailability(summary);
        }

        function loadCreatorInfo() {
            var accounts = getSelectedTikTokAccounts();
            state.loading = true;
            syncPublishAvailability(aggregateProfiles(state.profiles));

            if (!accounts.length) {
                state.loading = false;
                state.profiles = [];
                $(selectors.creatorError).addClass('d-none').text('');
                renderState();
                return;
            }

            $.ajax({
                url: @json(route('app.channeltiktokprofiles.creator-info')),
                type: 'POST',
                dataType: 'json',
                data: {
                    accounts: accounts,
                    team_id: getTeamId()
                },
                success: function (result) {
                    var data = result && result.data ? result.data : {};
                    var errors = data.errors || [];

                    state.loading = false;
                    state.profiles = data.profiles || [];

                    if (result.status !== 1) {
                        $(selectors.creatorError).removeClass('d-none').text(result.message || @json(__('Unable to load TikTok creator info.')));
                    } else if (errors.length) {
                        $(selectors.creatorError).removeClass('d-none').text(errors.join(' '));
                    } else {
                        $(selectors.creatorError).addClass('d-none').text('');
                    }

                    renderState();
                },
                error: function () {
                    state.loading = false;
                    state.profiles = [];
                    $(selectors.creatorError).removeClass('d-none').text(@json(__('Unable to load TikTok creator info.')));
                    renderState();
                }
            });
        }

        function bindEvents() {
            var mediaContainer;
            var observer;

            if (window.TikTokComposerPolicyBound) {
                return;
            }

            window.TikTokComposerPolicyBound = true;

            $(document).on('change', '.am-choice-body .checkbox-item', loadCreatorInfo);
            $(document).on('click', '.am-selected-list .remove', function () {
                setTimeout(loadCreatorInfo, 50);
            });
            $(document).on('change', '[name="type"]', renderState);
            $(document).on('change', selectors.privacy + ',' + selectors.commercial + ',' + selectors.yourBrand + ',' + selectors.branded, function () {
                renderState();
            });

            mediaContainer = document.querySelector('.file-selected-media .items');
            if (mediaContainer) {
                observer = new MutationObserver(function () {
                    renderState();
                });
                observer.observe(mediaContainer, {
                    childList: true,
                    subtree: true,
                    attributes: true
                });
            }
        }

        window.TikTokComposerPolicy = {
            init: function () {
                bindEvents();
                loadCreatorInfo();
                renderState();
            }
        };

        window.TikTokComposerPolicy.init();
    })(jQuery);
</script>
