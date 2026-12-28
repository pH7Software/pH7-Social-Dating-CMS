{if $show_get_started_section}
  {manual_include 'get_started_intro.inc.tpl'}
{/if}

{manual_include 'owner_review.inc.tpl'}

{manual_include 'launch_readiness.inc.tpl'}

{if $show_marketplace_discovery}
  {manual_include 'marketplace_discovery.inc.tpl'}
{/if}

{manual_include 'revenue_readiness.inc.tpl'}

{manual_include 'stat.tpl'}

{if $is_news_feed}
  <br /><hr /><br />
  {manual_include 'news.inc.tpl'}
{/if}
