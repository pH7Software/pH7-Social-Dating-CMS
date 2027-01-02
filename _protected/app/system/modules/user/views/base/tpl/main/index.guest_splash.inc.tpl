{if !empty($is_bg_photo)}
    <img class="splash-photo" src="{url_static}img/welcome.webp" alt="" fetchpriority="high" />
{elseif $is_bg_video}
    {manual_include 'splash_video_background.inc.tpl'}
{/if}

{if !$is_admin_auth AND !$is_aff_auth}
    <div class="col-md-8 login_block">
        {if !empty($studio_sample)}
            <form id="form_login_user" autocomplete="off">
                <div class="pfbc-element">
                    <label class="sr-only" for="sample-login-email">{lang 'Email'}</label>
                    <input type="email" id="sample-login-email" class="pfbc-textbox" placeholder="{lang 'Email'}" />
                </div>
                <div class="pfbc-element">
                    <label class="sr-only" for="sample-login-password">{lang 'Password'}</label>
                    <input type="password" id="sample-login-password" class="pfbc-textbox" placeholder="{lang 'Password'}" autocomplete="new-password" />
                </div>
                <div class="pfbc-element"><button type="submit">{% escape(UserDesignCore::loginButtonLabel(t('Login'))) %}</button></div>
                <div class="bt_login_remember">
                    <label><input type="checkbox" /> {lang 'Stay signed in'}</label>
                </div>
                <div class="bt_login_forgot"><a href="#">{lang 'Forgot your password?'}</a></div>
            </form>
        {else}
            {{ LoginSplashForm::display() }}
        {/if}
    </div>
{/if}

{if !$is_mobile}
    <div class="pull-left col-lg-7 col-md-8 col-sm-7 col-xs-11">
        {if !empty($studio_sample)}
            {{ $this->display('main/user_promo_block.inc.tpl', $sample_path) }}
        {else}
            {manual_include 'user_promo_block.inc.tpl'}
        {/if}
    </div>
{/if}

<div class="{if $is_admin_auth OR $is_aff_auth}pull-left{else}right splash_signup_block{/if} col-lg-4 col-md-4 col-sm-5 col-xs-11">
    <h1 class="red3 italic underline">{headline}</h1>

    {if $is_admin_auth OR $is_aff_auth}
        {manual_include 'switch_account.inc.tpl'}
    {else}
        <div class="login_button hidden center">
            <a href="{{ $design->url('user','main','login') }}" class="btn btn-primary btn-lg">
                <strong>{% escape(UserDesignCore::loginButtonLabel(t('Sign in'))) %}</strong>
            </a>
        </div>
    {/if}

    {if !empty($studio_sample)}
        {{ $this->display('main/sample_form.inc.tpl', $sample_path) }}
    {else}
        {{ JoinForm::step1() }}
    {/if}
</div>

{* Put signup first on phones. The classic grid can still place the introduction below login in landscape. *}
{if $is_mobile}
    <div class="pull-left s_tMarg col-lg-7 col-md-8 col-sm-7 col-xs-11">
        {if !empty($studio_sample)}
            {{ $this->display('main/user_promo_block.inc.tpl', $sample_path) }}
        {else}
            {manual_include 'user_promo_block.inc.tpl'}
        {/if}
    </div>
{/if}

{if !empty($home_design)}
    {{ DesignStudioCore::sections($home_design, $is_payment_enabled) }}
{/if}
