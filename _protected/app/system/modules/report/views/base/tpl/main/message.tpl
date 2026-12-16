<div class="col-md-8 col-md-offset-2">
    <p id="report-message-help">{lang 'A moderator can review this message and your reason. Leave out private contact details.'}</p>
    {if !empty($report_error)}
        <p class="alert alert-danger" role="alert">{% escape($report_error) %}</p>
    {/if}
    <form id="report-message-form" method="post" action="{% $str->escapeAttribute($report_form_url) %}">
        <input type="hidden" name="security_token" value="{% $str->escapeAttribute($report_token) %}" />
        <div class="form-group">
            <label for="report-message-description">{lang 'Reason for reporting'}</label>
            <textarea
                class="form-control"
                id="report-message-description"
                name="description"
                maxlength="{% $report_description_max_length %}"
                rows="4"
                aria-describedby="report-message-help"
                required
            >{% escape($report_description) %}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">{lang 'Submit report'}</button>
        <a class="btn btn-default" href="{{ $design->url('mail', 'main', 'inbox') }}">{lang 'Back to inbox'}</a>
    </form>
</div>
