/*
 * Title:           Chat Messenger
 * Description:     This Chat Messenger allows users to instantly communicate via messages and smileys.
 *                  It also has a warning system to alert the arrival of new messages.
 *
 * Author:          Pierre-Henry Soria <hello@ph7builder.com>
 * Copyright:       (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * License:         MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * Version:         1.4
 */

// This feature is only for members!


// Global variables
var sOriginalTitle = '', bWindowFocus = true;

var Messenger = {

    // Properties
    sUsername: null,
    sBoxTitle: '',
    iHeartbeatCount: 0,
    iMinHeartbeat: 1000,
    iMaxHeartbeat: 40000,
    iHeartbeatTimer: null,
    iBlinkOrder: 0,

    aNewMessages: new Array,
    aNewMessagesWin: new Array,
    aBoxes: new Array,
    aBoxFocus: new Array,
    aMinimizedBoxes: new Array,

    // Constructor
    Messenger: function () {
        this.iHeartbeatTime = this.iMinHeartbeat;
        this.bHeartbeatInProgress = false;
        oMe = this; // Self Object

        return this;
    },

    getEndpointUrl: function (sAction) {
        var sQuerySeparator = pH7Url.csrf === '' ? '?' : '&';

        return pH7Url.base + 'im/asset/ajax/Messenger/' + pH7Url.csrf + sQuerySeparator + 'act=' + sAction;
    },

    scheduleHeartbeat: function () {
        if (this.iHeartbeatTimer !== null) {
            clearTimeout(this.iHeartbeatTimer);
        }

        this.iHeartbeatTimer = setTimeout(function () {
            oMe.heartbeat();
        }, this.iHeartbeatTime);
    },

    // Methods
    restructureBoxes: function () {
        var iAlign = 0;

        for (x in this.aBoxes) {
            this.sBoxTitle = this.aBoxes[x];

            if ($("#chatbox_" + this.sBoxTitle).css('display') != 'none') {
                if (iAlign == 0) {
                    $("#chatbox_" + this.sBoxTitle)
                        .css('right', '20px');
                }
                else {
                    iWidth = (iAlign) * (225 + 7) + 20;
                    $("#chatbox_" + this.sBoxTitle).css('right', iWidth + 'px');
                }
                ++iAlign;
            }
        }
    },

    chatWith: function (sUser) {
        if (this._check(sUser)) {
            this.createBox(sUser);
            $("#chatbox_" + sUser + " .chatboxtextarea").focus();
        }
        else {
            $('.msg').addClass('alert alert-danger').text(pH7LangIM.cannot_chat_yourself).fadeOut(5000);
        }
    },

    createBox: function (sBoxTitle, iMinimizeBox) {
        if (!this._check(sBoxTitle)) return;

        if ($("#chatbox_" + sBoxTitle).length > 0) {
            if ($("#chatbox_" + sBoxTitle).css('display') == 'none') {
                $("#chatbox_" + sBoxTitle).css('display', 'block');
                this.restructureBoxes();
            }
            $("#chatbox_" + sBoxTitle + " .chatboxtextarea").focus();
            return;
        }

        $("<div />")
            .attr("id", "chatbox_" + sBoxTitle)
            .addClass("chatbox")
            .html('<div class="chatboxhead"><div class="chatboxtitle"></div><div class="chatboxoptions"><a href="javascript:void(0)" onclick="Messenger.toggleBoxGrowth(\'' + sBoxTitle + '\')">-</a> <a href="javascript:void(0)" onclick="Messenger.closeBox(\'' + sBoxTitle + '\')">X</a></div><br clear="all"/></div><div class="chatboxcontent"></div><div class="chatboxinput"><textarea class="chatboxtextarea"></textarea></div>')
            .appendTo($("body"));

        var oInput = $("#chatbox_" + sBoxTitle + " .chatboxinput");
        var oTextarea = oInput.find('textarea');
        var oTemplate = document.getElementById('chat_send');
        if (oTemplate) {
            oInput.append(oTemplate.content.cloneNode(true));
            oTextarea.attr('aria-label', oInput.find('button').attr('data-label'));
            oInput.find('button').on('click', function () {
                oMe.sendMessage(oTextarea[0], sBoxTitle);
            });
        }
        oTextarea.on('keydown', function (oEvent) {
            return oMe.checkBoxInputKey(oEvent, this, sBoxTitle);
        });

        $("#chatbox_" + sBoxTitle).css('bottom', '0px');

        $.post(pH7Url.base + 'user/asset/ajax/Api', {type: 'profile_link', param: sBoxTitle}, function (sUserLink) {
            $("#chatbox_" + sBoxTitle + ' .chatboxhead .chatboxtitle').html('<a href="' + sUserLink + '" target="_blank">' + sBoxTitle + '</a>');
        });

        iBoxesLength = 0;

        for (x in this.aBoxes) {
            if ($("#chatbox_" + this.aBoxes[x]).css('display') != 'none')
                ++iBoxesLength;
        }

        if (iBoxesLength == 0) {
            $("#chatbox_" + sBoxTitle).css('right', '20px');
        }
        else {
            iWidth = (iBoxesLength) * (225 + 7) + 20;
            $("#chatbox_" + sBoxTitle).css('right', iWidth + 'px');
        }

        this.aBoxes.push(sBoxTitle);

        if (iMinimizeBox == 1) {
            if ($.cookie('chatbox_minimized')) {
                this.aMinimizedBoxes = $.cookie('chatbox_minimized').split(/\|/);
            }

            var iMinimize = 0;
            for (j = 0; j < this.aMinimizedBoxes.length; j++) {
                if (this.aMinimizedBoxes[j] == sBoxTitle) {
                    iMinimize = 1;
                }
            }

            if (iMinimize == 1) {
                $('#chatbox_' + sBoxTitle + ' .chatboxcontent').css('display', 'none');
                $('#chatbox_' + sBoxTitle + ' .chatboxinput').css('display', 'none');
            }
        }

        this.aBoxFocus[sBoxTitle] = false;

        $("#chatbox_" + sBoxTitle + " .chatboxtextarea").blur(function () {
            oMe.aBoxFocus[sBoxTitle] = false;
            $("#chatbox_" + sBoxTitle + " .chatboxtextarea").removeClass('chatboxtextareaselected');
        }).focus(function () {
            oMe.aBoxFocus[sBoxTitle] = true;
            oMe.aNewMessages[sBoxTitle] = false;
            $('#chatbox_' + sBoxTitle + ' .chatboxhead')
                .removeClass('chatboxblink');
            $("#chatbox_" + sBoxTitle + " .chatboxtextarea")
                .addClass('chatboxtextareaselected');
        });

        $("#chatbox_" + sBoxTitle).click(function () {
            if ($('#chatbox_' + sBoxTitle + ' .chatboxcontent').css('display') != 'none') {
                $("#chatbox_" + sBoxTitle + " .chatboxtextarea").focus();
            }
        });

        $("#chatbox_" + sBoxTitle).show();
    },
    heartbeat: function () {
        if (this.bHeartbeatInProgress) {
            return;
        }

        this.bHeartbeatInProgress = true;

        var iItemsFound = 0;

        if (bWindowFocus == false) {
            var iBlinkNumber = 0, iTitleChanged = 0;

            for (x in this.aNewMessagesWin) {
                if (this.aNewMessagesWin[x] == true) {
                    ++iBlinkNumber;
                    if (iBlinkNumber >= this.iBlinkOrder) {
                        document.title = x + ' ' + pH7LangIM.say;
                        iTitleChanged = 1;
                        break;
                    }
                }
            }

            if (iTitleChanged == 0) {
                document.title = sOriginalTitle;
                this.iBlinkOrder = 0;
            }
            else {
                ++this.iBlinkOrder;
            }

        }
        else {
            for (x in this.aNewMessagesWin)
                this.aNewMessagesWin[x] = false;
        }

        for (x in this.aNewMessages) {
            if (this.aNewMessages[x] == true) {
                if (this.aBoxFocus[x] == false) {
                    oMe.soundAlert();
                    //TODO: Add toggle all or none policy, otherwise it looks awkward.
                    $('#chatbox_' + x + ' .chatboxhead').toggleClass('chatboxblink');
                }
            }
        }

        $.ajax(
            {
                url: this.getEndpointUrl('heartbeat'),
                type: 'POST',
                cache: false,
                dataType: "json",

                success: function (oData) {
                    $.each(oData.items, function (i, oItem) {
                        oMe.sBoxTitle = oItem.user;

                        if ($("#chatbox_" + oMe.sBoxTitle).length <= 0)
                            oMe.createBox(oMe.sBoxTitle);

                        if ($("#chatbox_" + oMe.sBoxTitle).css('display') == 'none') {
                            $("#chatbox_" + oMe.sBoxTitle).css('display', 'block');
                            oMe.restructureBoxes();
                        }

                        if (oItem.status == 1) {
                            oItem.user = oMe.sUsername;
                        }

                        if (oItem.status == 2) {
                            $("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent").append('<div class="chatboxmessage"><span class="chatboxinfo">' + oItem.msg + '</span></div>');
                        }
                        else {
                            oMe.aNewMessages[oMe.sBoxTitle] = true;
                            oMe.aNewMessagesWin[oMe.sBoxTitle] = true;
                            $("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent").append('<div class="chatboxmessage"><span class="chatboxmessagefrom">' + oItem.user + ':&nbsp;&nbsp;</span><span class="chatboxmessagecontent">' + oItem.msg + '</span></div>');
                        }

                        $("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent").scrollTop($("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent")[0].scrollHeight);
                        iItemsFound += 1;
                    });

                    ++oMe.iHeartbeatCount;

                    if (iItemsFound > 0) {
                        oMe.iHeartbeatTime = oMe.iMinHeartbeat;
                        oMe.iHeartbeatCount = 1;
                    }
                    else if (oMe.iHeartbeatCount >= 10) {
                        oMe.iHeartbeatTime *= 2;
                        oMe.iHeartbeatCount = 1;
                        if (oMe.iHeartbeatTime > oMe.iMaxHeartbeat) {
                            oMe.iHeartbeatTime = oMe.iMaxHeartbeat;
                        }
                    }
                },
                complete: function () {
                    oMe.bHeartbeatInProgress = false;
                    oMe.scheduleHeartbeat();
                }
            });
    },

    closeBox: function (sBoxTitle) {
        $('#chatbox_' + sBoxTitle).css('display', 'none');
        this.restructureBoxes();

        $.post(this.getEndpointUrl('close'), {box: sBoxTitle});
    },

    toggleBoxGrowth: function (sBoxTitle) {
        if ($('#chatbox_' + sBoxTitle + ' .chatboxcontent').css('display') == 'none') {
            if ($.cookie('chatbox_minimized'))
                this.aMinimizedBoxes = $.cookie('chatbox_minimized').split(/\|/);

            var sNewCookie = '';

            for (i = 0; i < this.aMinimizedBoxes.length; i++) {
                if (this.aMinimizedBoxes[i] != sBoxTitle) {
                    sNewCookie += sBoxTitle + '|';
                }
            }

            sNewCookie = sNewCookie.slice(0, -1);


            $.cookie('chatbox_minimized', sNewCookie);
            $('#chatbox_' + sBoxTitle + ' .chatboxcontent').css('display', 'block');
            $('#chatbox_' + sBoxTitle + ' .chatboxinput').css('display', '');
            $("#chatbox_" + sBoxTitle + " .chatboxcontent")
                .scrollTop($("#chatbox_" + sBoxTitle + " .chatboxcontent")[0].scrollHeight);
        }
        else {
            var sNewCookie = sBoxTitle;

            if ($.cookie('chatbox_minimized'))
                sNewCookie += '|' + $.cookie('chatbox_minimized');

            $.cookie('chatbox_minimized', sNewCookie);
            $('#chatbox_' + sBoxTitle + ' .chatboxcontent').css('display', 'none');
            $('#chatbox_' + sBoxTitle + ' .chatboxinput').css('display', 'none');
        }
    },

    sendMessage: function (oTextarea, sBoxTitle) {
        var sDraft = oTextarea.value;
        var sMessage = sDraft.trim();
        var oInput = $(oTextarea).parent();
        var oButton = oInput.find('button');
        var oStatus = oInput.find('[role="status"]');

        if (!sMessage || oInput.attr('aria-busy') === 'true') {
            return;
        }

        oInput.attr('aria-busy', 'true');
        oButton.prop('disabled', true);
        oStatus.text(oButton.attr('data-sending'));
        this.iHeartbeatTime = this.iMinHeartbeat;
        this.iHeartbeatCount = 1;

        $.ajax({
            url: this.getEndpointUrl('send'),
            type: 'POST',
            data: {to: sBoxTitle, message: sMessage},
            dataType: 'json',
            timeout: 20000
        }).done(function (oData) {
            if (!oData || typeof oData.sent !== 'boolean' || typeof oData.msg !== 'string') {
                showUnconfirmed();
                return;
            }

            oStatus.empty();
            if (oData.sent && oTextarea.value === sDraft) {
                $(oTextarea).val('').css('height', '');
            }

            // The server formats emoticons and links, including offline and membership guidance.
            var oContent = oInput.siblings('.chatboxcontent');
            var oMessage = $('<div class="chatboxmessage">').appendTo(oContent);
            if (oData.sent) {
                $('<span class="chatboxmessagefrom">').text(oData.user + ':  ').appendTo(oMessage);
            }
            $('<span class="chatboxmessagecontent">').html(oData.msg).appendTo(oMessage);
            oContent.scrollTop(oContent[0].scrollHeight);
        }).fail(showUnconfirmed).always(function () {
            oInput.removeAttr('aria-busy');
            oButton.prop('disabled', false);
        });

        function showUnconfirmed() {
            oStatus.text(oButton.attr('data-unconfirmed'));
        }
    },

    checkBoxInputKey: function (oEvent, oBoxTextarea, sBoxTitle) {
        var bComposing = oEvent.keyCode === 229 || (oEvent.originalEvent && oEvent.originalEvent.isComposing);
        if (oEvent.key === 'Enter' && !oEvent.shiftKey && !bComposing) {
            if (oEvent.repeat) {
                return false;
            }
            this.sendMessage(oBoxTextarea, sBoxTitle);
            return false;
        }

        var iAdjustedHeight = oBoxTextarea.clientHeight;
        var iMaxHeight = 94;

        if (iMaxHeight > iAdjustedHeight) {
            iAdjustedHeight = Math.max(oBoxTextarea.scrollHeight, iAdjustedHeight);
            if (iMaxHeight) iAdjustedHeight = Math.min(iMaxHeight, iAdjustedHeight);
            if (iAdjustedHeight > oBoxTextarea.clientHeight) $(oBoxTextarea).css('height', iAdjustedHeight + 8 + 'px');
        }
        else {
            $(oBoxTextarea).css('overflow', 'auto');
        }
    },

    startSession: function () {
        $.ajax(
            {
                url: this.getEndpointUrl('startsession'),
                type: 'POST',
                cache: false,
                dataType: "json",
                success: function (oData) {
                    oMe.sUsername = oData.user;

                    $.each(oData.items, function (i, oItem) {
                        oMe.sBoxTitle = oItem.user;

                        if ($("#chatbox_" + oMe.sBoxTitle).length <= 0) {
                            oMe.createBox(oMe.sBoxTitle, 1);
                        }

                        if (oItem.status == 1) {
                            oItem.user = oMe.sUsername;
                        }

                        if (oItem.status == 2) {
                            $("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent").append('<div class="chatboxmessage"><span class="chatboxinfo">' + oItem.msg + '</span></div>');
                        }
                        else {
                            $("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent").append('<div class="chatboxmessage"><span class="chatboxmessagefrom">' + oItem.user + ':&nbsp;&nbsp;</span><span class="chatboxmessagecontent">' + oItem.msg + '</span></div>');
                        }
                    });

                    for (i = 0; i < oMe.aBoxes.length; i++) {
                        oMe.sBoxTitle = oMe.aBoxes[i];
                        $("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent").scrollTop($("#chatbox_" + oMe.sBoxTitle + " .chatboxcontent")[0].scrollHeight);
                    }

                    oMe.scheduleHeartbeat();
                }
            });
    },

    soundAlert: function () {
        $.sound.play(pH7Url.stic + 'sound/purr.mp3');
    },

    _check: function (sUser) {
        if (sUser == this.sUsername) {
            return false;
        }
        return true;
    }

};

$(document).ready(function () {
    sOriginalTitle = document.title;

    Messenger.Messenger().startSession();

    $([window, document]).blur(function () {
        bWindowFocus = false;
    }).focus(function () {
        bWindowFocus = true;
        document.title = sOriginalTitle;
    });
});
