<!doctype html>
<html lang="{% $config->values['language']['lang'] %}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; form-action 'none'; base-uri 'none'" />
    <title>{h1_title}</title>
    <meta name="robots" content="noindex,nofollow" />
    {{ $design->staticFiles('css', PH7_STATIC . PH7_CSS, 'bootstrap.css,bootstrap_customize.css,animate.css') }}
    {{ $design->staticFiles('css', $theme_path, 'common.css,style.css,layout.css,like.css,color.css,form.css,js/jquery/rating.css,js/jquery/apprise.css,js/jquery/tipTip.css,design_system.css') }}
    {{ $design->staticFiles('css', $theme_path, 'menu.css') }}
    {if $screen === 'home' AND ($show_guest_theme OR $is_mobile)}{{ $design->staticFiles('css', $theme_path, 'splash.css') }}{/if}
    <link rel="stylesheet" href="{url_relative}asset/css/color.css?v={button_version}" />
    <link rel="stylesheet" href="{url_static}css/studio.css?v={studio_version}" />
    <style>{sample_css}</style>
    <style>html body.ph7-studio * {animation:none!important;transition:none!important;}html body.ph7-studio{padding-top:0!important;} body.ph7-studio .navbar-fixed-top{position:relative}</style>
</head>
<body class="{studio_classes}">
<header>
    {if $screen === 'home'}
        <div class="row"><div id="logo" class="col-md-8"><h1><a href="#">{site_name}</a></h1></div></div>
    {else}
        {{ $this->display('top_menu.inc.tpl', $sample_theme) }}
        {{ $this->display('headings.inc.tpl', $sample_theme) }}
    {/if}
</header>
<main role="main" class="container" id="content">
    {if $screen === 'home'}
        {if $show_guest_theme OR $is_mobile}
            {{ $this->display('main/index.guest_splash.inc.tpl', $sample_path) }}
        {else}
            {{ $this->display('main/index.guest.inc.tpl', $sample_path) }}
        {/if}
    {elseif $screen === 'login'}
        {{ $this->display('main/login.tpl', $sample_path) }}
    {elseif $screen === 'signup'}
        {{ $this->display('signup/step1.tpl', $sample_path) }}
    {elseif $screen === 'payment'}
        {{ $this->display('main/membership.tpl', PH7_PATH_SYS_MOD . 'payment/views/base/') }}
    {elseif $screen === 'browse'}
        {{ $this->display('browse_user.inc.tpl', $sample_theme) }}
    {elseif $screen === 'profile'}
        <div class="content">
            <div class="avatar"><img width="96" height="96" src="{url_tpl_img}icon/visitor_no_picture-200.svg" alt="" /></div>
            {{ $this->display('profile/member_name.inc.tpl', $sample_path) }}
            {{ $this->display('profile/about_member.inc.tpl', $sample_path) }}
        </div>
    {elseif $screen === 'mail'}
        {{ $this->display('main/msg.inc.tpl', PH7_PATH_SYS_MOD . 'mail/views/base/') }}
    {elseif $screen === 'forum'}
        {{ $this->display('forum/topic.tpl', PH7_PATH_SYS_MOD . 'forum/views/base/') }}
    {/if}
</main>
<footer><div role="contentinfo">
    <div class="ft_copy"><p>{{ $design->link(true, true, true) }}</p></div>
    {{ $this->display('bottom_menu.inc.tpl', $sample_theme) }}
</div></footer>
</body>
</html>
