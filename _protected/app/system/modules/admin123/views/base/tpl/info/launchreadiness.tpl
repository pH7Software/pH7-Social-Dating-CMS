<div class="row">
    <div class="col-md-7">
        <section class="panel panel-default" aria-labelledby="launch-automated-title">
            <div class="panel-heading">
                <h2 class="panel-title" id="launch-automated-title">{lang 'Automated checks'}</h2>
            </div>
            <div class="panel-body">
                <p>{lang 'These results reflect the PHP process serving this page.'}</p>
                <a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'language') }}">{lang 'PHP Configuration'}</a>
            </div>
            <ul class="list-group">
                {each $aCheck in $launch_checks}
                    <li class="list-group-item">
                        <strong>{% escape($aCheck['name']) %}</strong>
                        {if $aCheck['status'] === 'fail'}
                            <span class="label label-danger">{lang 'Needs attention'}</span>
                        {elseif $aCheck['status'] === 'warning'}
                            <span class="label label-warning">{lang 'Warning'}</span>
                        {else}
                            <span class="label label-success">{lang 'Passed'}</span>
                        {/if}
                        <div>{% escape($aCheck['detail']) %}</div>
                    </li>
                {/each}
            </ul>
            <div class="panel-footer">
                <p>{lang 'Run the same health report from the installation root to check your command-line PHP environment.'}</p>
                <p><code>php _tools/cli/ph7cms health:report --require-completed-cron</code></p>
                <a href="https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/20.x/_tools/cli/README.md#operator-health-report">{lang 'CLI health report guide'}</a>
            </div>
        </section>
    </div>

    <div class="col-md-5">
        <section class="panel panel-default" aria-labelledby="launch-manual-title">
            <div class="panel-heading">
                <h2 class="panel-title" id="launch-manual-title">{lang 'Checks to confirm yourself'}</h2>
            </div>
            <div class="panel-body" data-launch-readiness="{% $str->escapeAttribute(\PH7\Framework\Mvc\Router\Uri::get(PH7_ADMIN_MOD, 'main', 'index')) %}">
                <p id="launch-manual-help">{lang 'Use two test accounts in separate browser sessions. Restore backups in a separate environment. These reminders are saved in this browser when storage is available.'}</p>
                {if $launch_signup_url}
                    <div class="form-group">
                        <label for="launch-signup-url">{lang 'Public signup link'}</label>
                        <p id="launch-signup-help">
                            {lang 'Open this link in a private browser window and create a test account.'}
                            {% escape($launch_signup_help) %}
                        </p>
                        <div class="input-group">
                            <input type="text" id="launch-signup-url" class="form-control" value="{% $str->escapeAttribute($launch_signup_url) %}" aria-describedby="launch-signup-help" dir="ltr" readonly />
                            <span class="input-group-btn hidden" id="launch-copy-signup">
                                <button type="button" class="btn btn-default">{lang 'Copy link'}</button>
                            </span>
                        </div>
                        <div id="launch-signup-status" role="status"
                             data-copied="{% $str->escapeAttribute(t('Signup link copied.')) %}"
                             data-copy-failed="{% $str->escapeAttribute(t('Copy the selected link manually.')) %}"></div>
                    </div>
                {else}
                    <p>{lang 'Public signup is unavailable while maintenance mode is on.'}
                        <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=general">{lang 'General Settings'}</a>
                    </p>
                {/if}
                <ul class="list-unstyled">
                    <li class="checkbox">
                        <label><input type="checkbox" value="privacy" aria-describedby="launch-manual-help" /> {lang 'I named the site operator, explained data use and retention, and tested the privacy contact and cookie choices.'}</label>
                        <div>
                            <a href="{{ $design->url('page', 'main', 'privacy') }}">{lang 'Privacy Policy'}</a> ·
                            <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'analyticsapi') }}">{lang 'Analytics'}</a>
                        </div>
                    </li>
                    <li class="checkbox">
                        <label><input type="checkbox" value="discovery" aria-describedby="launch-manual-help" /> {lang 'I signed up as a member and found a second test profile.'}</label>
                        <div>
                            <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=registration">{lang 'Registration'}</a> ·
                            <a href="{{ $design->url(PH7_ADMIN_MOD, 'user', 'add') }}">{lang 'Add User'}</a>
                        </div>
                    </li>
                    {if $is_mail_enabled}
                        <li class="checkbox">
                            <label><input type="checkbox" value="messaging" aria-describedby="launch-manual-help launch-message-help" /> {lang 'I sent a private message and read it from the other account.'}</label>
                            <div id="launch-message-help">{% escape($launch_message_help) %}</div>
                            {if $is_payment_enabled}
                                <div><a href="{{ $design->url('payment', 'admin', 'membershiplist') }}">{lang 'Memberships List'}</a></div>
                            {/if}
                        </li>
                    {/if}
                    <li class="checkbox">
                        <label><input type="checkbox" value="report" aria-describedby="launch-manual-help" /> {lang 'I reported a test profile and reviewed the report as an administrator.'}</label>
                        <div><a href="{{ $design->url('report', 'admin', 'index') }}">{lang 'Reports'}</a></div>
                    </li>
                    <li class="checkbox">
                        <label><input type="checkbox" value="mail" aria-describedby="launch-manual-help" /> {lang 'I received a registration or password reset email.'}</label>
                        <div><a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=email">{lang 'Email settings'}</a></div>
                    </li>
                    <li class="checkbox">
                        <label><input type="checkbox" value="cron" aria-describedby="launch-manual-help" /> {lang 'I verified the scheduled jobs ran successfully.'}</label>
                        <div><a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=automation">{lang 'Automation settings'}</a></div>
                    </li>
                    <li class="checkbox">
                        <label><input type="checkbox" value="restore" aria-describedby="launch-manual-help" /> {lang 'I restored a backup into a separate environment.'}</label>
                        <div><a href="{{ $design->url(PH7_ADMIN_MOD, 'tool', 'backup') }}">{lang 'Backup Manager'}</a></div>
                    </li>
                </ul>
            </div>
            {if $is_payment_enabled}
                <div class="panel-footer">
                    <strong>{lang 'Paid memberships (optional)'}</strong>
                    {if !$payment_readiness}
                        <p>{lang 'Payment setup could not be checked. Review the payment configuration and database connection.'}</p>
                    {elseif !$payment_readiness['paid_membership']}
                        <p>{lang 'To sell memberships, enable a plan with a price above zero.'}</p>
                    {elseif !$payment_readiness['payment_gateway'] && !$payment_readiness['mode_notice']}
                        <p>{lang 'Members cannot buy a plan until you configure a payment gateway.'}</p>
                    {/if}
                    {if $payment_readiness && $payment_readiness['mode_notice']}
                        <p>{% escape($payment_readiness['mode_notice']) %}</p>
                    {/if}
                    {if $payment_readiness && $payment_readiness['signup_notice']}
                        <p>
                            {% escape($payment_readiness['signup_notice']) %}
                            <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=registration">{lang 'Default Membership Group'}</a>
                        </p>
                    {/if}
                    <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}">{lang 'Memberships List'}</a> ·
                    <a href="{{ $design->url('payment', 'admin', 'config') }}">{lang 'Configure Payment Gateways'}</a>
                </div>
            {/if}
            <div class="panel-footer">
                <a href="https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/20.x/docs/LAUNCH_CHECKLIST.md">{lang 'Read the full launch checklist'}</a>
            </div>
        </section>
    </div>
</div>
