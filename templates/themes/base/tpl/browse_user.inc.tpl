<div class="box-left col-md-3 col-lg-3 col-xl-2">
    <div role="search" class="design-box">
        <h2>{lang 'Quick Search'}</h2>
        {if !empty($studio_sample)}
            <label for="sample-town">{lang 'City'}</label>
            <input id="sample-town" class="form-control" />
            <button type="button" class="btn btn-primary">{lang 'Search'}</button>
        {else}
            {{ SearchUserCoreForm::quick(PH7_WIDTH_SEARCH_FORM) }}
        {/if}
    </div>
</div>

<div class="box-right col-xs-12 col-md-9 col-lg-9 col-xl-9 col-xl-offset-1">
    {if empty($users)}
        <div class="empty_state">
            <span class="empty_state_icon" role="img" aria-label="{lang 'Telescope'}">🔭</span>
            <h3>{lang 'No members match your search (yet!)'}</h3>
            <p>{lang 'Try widening the age range, choosing a bigger city, or clearing some filters in the Quick Search.'}</p>
            {if !$is_user_auth}
                <a class="btn btn-primary" href="{{ $design->url('user', 'signup', 'step1') }}">{lang 'Join for free!'}</a>
            {/if}
        </div>
    {else}
        {each $user in $users}
            {{ $country_name = t($user->country) }}
            {{ $age = UserBirthDateCore::getAgeFromBirthDate($user->birthDate) }}

            <div class="col-xs-6 col-md-4 col-lg-3 thumb_photo">
                {if empty($studio_sample)}{{ UserDesignCoreModel::userStatus($user->profileId) }}{/if}

                {* Sex Icon *}
                {if $user->sex === GenderTypeUserCore::MALE}
                    {{ $sex_ico = ' <span class=green>&#9794;</span>' }}
                {elseif $user->sex === GenderTypeUserCore::FEMALE}
                    {{ $sex_ico = ' <span class=pink>&#9792;</span>' }}
                {else}
                    {{ $sex_ico = '' }}
                {/if}

                <figure>
                    {if !empty($studio_sample)}
                        <img src="{url_tpl_img}icon/visitor_no_picture-200.svg" width="150" height="150" alt="" />
                    {else}
                        {{ $avatarDesign->get($user->username, $user->firstName, $user->sex, 150) }}
                    {/if}
                    <figcaption class="cy_ico">
                        <a href="{% (new UserCore)->getProfileLink($user->username) %}" title="{lang 'Name: %0%', $user->firstName}<br> {lang 'Gender: %0% %1%', t($user->sex), $sex_ico}<br> {lang 'Seeking: %0%', t($user->matchSex)}<br> {lang 'Age: %0%', $age}<br> {lang 'From: %0%', $country_name}<br> {lang 'City: %0%', $str->escapeAttribute($str->upperFirst($user->city))}<br> {lang 'State: %0%', $str->escapeAttribute($str->upperFirst($user->state))}">
                            <strong>{% $str->extract($user->username, PH7_MAX_USERNAME_LENGTH_SHOWN) %}</strong>
                        </a> <img src="{{ $design->getSmallFlagIcon($user->country) }}" alt="{country_name}" title="{lang 'From %0%', $country_name}" />
                    </figcaption>
                </figure>

                {if $is_admin_auth}
                    <p class="small">
                        <a href="{{ $design->url(PH7_ADMIN_MOD,'user','loginuseras',$user->profileId) }}" title="{lang 'Login As a member'}">{lang 'Login'}</a> •
                        {if $user->ban == UserCore::BAN_STATUS}
                            {{ $design->popupLinkConfirm(t('UnBan'), PH7_ADMIN_MOD, 'user', 'unban', $user->profileId) }}
                        {else}
                            {{ $design->popupLinkConfirm(t('Ban'), PH7_ADMIN_MOD, 'user', 'ban', $user->profileId) }}
                        {/if}
                        • <br />{{ $design->popupLinkConfirm(t('Delete'), PH7_ADMIN_MOD, 'user', 'delete', $user->profileId.'_'.$user->username) }} •
                        {{ $design->ip($user->ip) }}
                    </p>
                {/if}
            </div>
        {/each}

        {if empty($studio_sample)}{main_include 'page_nav.inc.tpl'}{/if}
    {/if}
</div>
