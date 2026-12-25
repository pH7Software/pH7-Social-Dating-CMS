{if $is_bg_video}
    {* If Splash Video Background is enabled in the admin panel *}
    {manual_include 'splash_video_background.inc.tpl'}
{/if}

{if !$is_admin_auth AND !$is_aff_auth}
    <div class="col-md-8 login_block animated fadeInDown">
        {{ LoginSplashForm::display() }}
    </div>
{/if}

{if !$is_mobile}
    <div class="pull-left col-lg-7 col-md-8 col-sm-7 col-xs-11 animated fadeInLeft">
        {manual_include 'user_promo_block.inc.tpl'}
    </div>
{/if}

<div class="{if $is_admin_auth OR $is_aff_auth}pull-left{else}right splash_signup_block{/if} col-lg-4 col-md-4 col-sm-5 col-xs-11 animated fadeInRight">
    <h1 class="red3 italic underline">{headline}</h1>

    {if $is_admin_auth OR $is_aff_auth}
        {manual_include 'switch_account.inc.tpl'}
    {else}
        <div class="login_button hidden center">
            <a href="{{ $design->url('user','main','login') }}" class="btn btn-primary btn-lg">
                <strong>{lang 'Sign in'}</strong>
            </a>
        </div>
    {/if}

    {{ JoinForm::step1() }}

    {if $is_mobile}
        <div class="s_tMarg"></div>
        {manual_include 'user_promo_block.inc.tpl'}
    {/if}
</div>
