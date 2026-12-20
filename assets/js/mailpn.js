(function($) {
	'use strict';

  window.mailpn_pad = function (str, max) {
	  var str = str.toString();
	  return str.length < max ? pad('0' + str, max) : str;
	}

	window.mailpn_empty = function (element) {
    return !(typeof element !== 'undefined');
	}

  window.mailpn_in_array = function (needle, haystack) {
    var length = haystack.length;
    for(var i = 0; i < length; i++) {
        if(haystack[i] == needle) return true;
    }

    return false;
  }

  window.mailpn_sanitize_title = function (title, separator = '-') {
    var diacritics_map;

    return remove_single_trailing_dash(replace_spaces_with_dash(remove_html_entities(remove_accents(title.replace(/<[^>]+>/ig, '')).toLowerCase().replace(/&(?:(?:nbsp)|(?:ndash)|(?:mdash));/g, separator)).replace(/[\/\.]/g, separator).replace(/[^\w\s-]+/g, '')));

    function remove_html_entities(str) {
      return str.replace(/&.*?;/g, '');
    }

    function replace_spaces_with_dash(str) {
      return str.replace(/ +/g, separator).replace(/-{2,}/g, separator);
    }

    function remove_single_trailing_dash(str) {
      if ('-' === str.substr(str.length - 1)) {
        return str.substr(0, str.length - 1);
      }
      return str;
    }

    function get_diacritics_removal_map() {
      if (diacritics_map) {
        return diacritics_map;
      }

      var default_diacritics_removal_map = [
        {'base':'-', 'letters':'\u2013\u2014\u00A0'},
        {'base':'A', 'letters':'\u0041\u24B6\uFF21\u00C0\u00C1\u00C2\u1EA6\u1EA4\u1EAA\u1EA8\u00C3\u0100\u0102\u1EB0\u1EAE\u1EB4\u1EB2\u0226\u01E0\u00C4\u01DE\u1EA2\u00C5\u01FA\u01CD\u0200\u0202\u1EA0\u1EAC\u1EB6\u1E00\u0104\u023A\u2C6F'},
        {'base':'AA','letters':'\uA732'},
        {'base':'AE','letters':'\u00C6\u01FC\u01E2'},
        {'base':'AO','letters':'\uA734'},
        {'base':'AU','letters':'\uA736'},
        {'base':'AV','letters':'\uA738\uA73A'},
        {'base':'AY','letters':'\uA73C'},
        {'base':'B', 'letters':'\u0042\u24B7\uFF22\u1E02\u1E04\u1E06\u0243\u0182\u0181'},
        {'base':'C', 'letters':'\u0043\u24B8\uFF23\u0106\u0108\u010A\u010C\u00C7\u1E08\u0187\u023B\uA73E'},
        {'base':'D', 'letters':'\u0044\u24B9\uFF24\u1E0A\u010E\u1E0C\u1E10\u1E12\u1E0E\u0110\u018B\u018A\u0189\uA779\u00D0'},
        {'base':'DZ','letters':'\u01F1\u01C4'},
        {'base':'Dz','letters':'\u01F2\u01C5'},
        {'base':'E', 'letters':'\u0045\u24BA\uFF25\u00C8\u00C9\u00CA\u1EC0\u1EBE\u1EC4\u1EC2\u1EBC\u0112\u1E14\u1E16\u0114\u0116\u00CB\u1EBA\u011A\u0204\u0206\u1EB8\u1EC6\u0228\u1E1C\u0118\u1E18\u1E1A\u0190\u018E'},
        {'base':'F', 'letters':'\u0046\u24BB\uFF26\u1E1E\u0191\uA77B'},
        {'base':'G', 'letters':'\u0047\u24BC\uFF27\u01F4\u011C\u1E20\u011E\u0120\u01E6\u0122\u01E4\u0193\uA7A0\uA77D\uA77E'},
        {'base':'H', 'letters':'\u0048\u24BD\uFF28\u0124\u1E22\u1E26\u021E\u1E24\u1E28\u1E2A\u0126\u2C67\u2C75\uA78D'},
        {'base':'I', 'letters':'\u0049\u24BE\uFF29\u00CC\u00CD\u00CE\u0128\u012A\u012C\u0130\u00CF\u1E2E\u1EC8\u01CF\u0208\u020A\u1ECA\u012E\u1E2C\u0197'},
        {'base':'J', 'letters':'\u004A\u24BF\uFF2A\u0134\u0248'},
        {'base':'K', 'letters':'\u004B\u24C0\uFF2B\u1E30\u01E8\u1E32\u0136\u1E34\u0198\u2C69\uA740\uA742\uA744\uA7A2'},
        {'base':'L', 'letters':'\u004C\u24C1\uFF2C\u013F\u0139\u013D\u1E36\u1E38\u013B\u1E3C\u1E3A\u0141\u023D\u2C62\u2C60\uA748\uA746\uA780'},
        {'base':'LJ','letters':'\u01C7'},
        {'base':'Lj','letters':'\u01C8'},
        {'base':'M', 'letters':'\u004D\u24C2\uFF2D\u1E3E\u1E40\u1E42\u2C6E\u019C'},
        {'base':'N', 'letters':'\u004E\u24C3\uFF2E\u01F8\u0143\u00D1\u1E44\u0147\u1E46\u0145\u1E4A\u1E48\u0220\u019D\uA790\uA7A4'},
        {'base':'NJ','letters':'\u01CA'},
        {'base':'Nj','letters':'\u01CB'},
        {'base':'O', 'letters':'\u004F\u24C4\uFF2F\u00D2\u00D3\u00D4\u1ED2\u1ED0\u1ED6\u1ED4\u00D5\u1E4C\u022C\u1E4E\u014C\u1E50\u1E52\u014E\u022E\u0230\u00D6\u022A\u1ECE\u0150\u01D1\u020C\u020E\u01A0\u1EDC\u1EDA\u1EE0\u1EDE\u1EE2\u1ECC\u1ED8\u01EA\u01EC\u00D8\u01FE\u0186\u019F\uA74A\uA74C'},
          {'base':'OI','letters':'\u01A2'},
        {'base':'OO','letters':'\uA74E'},
        {'base':'OU','letters':'\u0222'},
        {'base':'OE','letters':'\u008C\u0152'},
        {'base':'oe','letters':'\u009C\u0153'},
        {'base':'P', 'letters':'\u0050\u24C5\uFF30\u1E54\u1E56\u01A4\u2C63\uA750\uA752\uA754'},
        {'base':'Q', 'letters':'\u0051\u24C6\uFF31\uA756\uA758\u024A'},
        {'base':'R', 'letters':'\u0052\u24C7\uFF32\u0154\u1E58\u0158\u0210\u0212\u1E5A\u1E5C\u0156\u1E5E\u024C\u2C64\uA75A\uA7A6\uA782'},
        {'base':'S', 'letters':'\u0053\u24C8\uFF33\u1E9E\u015A\u1E64\u015C\u1E60\u0160\u1E66\u1E62\u1E68\u0218\u015E\u2C7E\uA7A8\uA784'},
        {'base':'T', 'letters':'\u0054\u24C9\uFF34\u1E6A\u0164\u1E6C\u021A\u0162\u1E70\u1E6E\u0166\u01AC\u01AE\u023E\uA786'},
        {'base':'TZ','letters':'\uA728'},
        {'base':'U', 'letters':'\u0055\u24CA\uFF35\u00D9\u00DA\u00DB\u0168\u1E78\u016A\u1E7A\u016C\u00DC\u01DB\u01D7\u01D5\u01D9\u1EE6\u016E\u0170\u01D3\u0214\u0216\u01AF\u1EEA\u1EE8\u1EEE\u1EEC\u1EF0\u1EE4\u1E72\u0172\u1E76\u1E74\u0244'},
        {'base':'V', 'letters':'\u0056\u24CB\uFF36\u1E7C\u1E7E\u01B2\uA75E\u0245'},
        {'base':'VY','letters':'\uA760'},
        {'base':'W', 'letters':'\u0057\u24CC\uFF37\u1E80\u1E82\u0174\u1E86\u1E84\u1E88\u2C72'},
        {'base':'X', 'letters':'\u0058\u24CD\uFF38\u1E8A\u1E8C'},
        {'base':'Y', 'letters':'\u0059\u24CE\uFF39\u1EF2\u00DD\u0176\u1EF8\u0232\u1E8E\u0178\u1EF6\u1EF4\u01B3\u024E\u1EFE'},
        {'base':'Z', 'letters':'\u005A\u24CF\uFF3A\u0179\u1E90\u017B\u017D\u1E92\u1E94\u01B5\u0224\u2C7F\u2C6B\uA762'},
        {'base':'a', 'letters':'\u0061\u24D0\uFF41\u1E9A\u00E0\u00E1\u00E2\u1EA7\u1EA5\u1EAB\u1EA9\u00E3\u0101\u0103\u1EB1\u1EAF\u1EB5\u1EB3\u0227\u01E1\u00E4\u01DF\u1EA3\u00E5\u01FB\u01CE\u0201\u0203\u1EA1\u1EAD\u1EB7\u1E01\u0105\u2C65\u0250'},
        {'base':'aa','letters':'\uA733'},
        {'base':'ae','letters':'\u00E6\u01FD\u01E3'},
        {'base':'ao','letters':'\uA735'},
        {'base':'au','letters':'\uA737'},
        {'base':'av','letters':'\uA739\uA73B'},
        {'base':'ay','letters':'\uA73D'},
        {'base':'b', 'letters':'\u0062\u24D1\uFF42\u1E03\u1E05\u1E07\u0180\u0183\u0253'},
        {'base':'c', 'letters':'\u0063\u24D2\uFF43\u0107\u0109\u010B\u010D\u00E7\u1E09\u0188\u023C\uA73F\u2184'},
        {'base':'d', 'letters':'\u0064\u24D3\uFF44\u1E0B\u010F\u1E0D\u1E11\u1E13\u1E0F\u0111\u018C\u0256\u0257\uA77A'},
        {'base':'dz','letters':'\u01F3\u01C6'},
        {'base':'e', 'letters':'\u0065\u24D4\uFF45\u00E8\u00E9\u00EA\u1EC1\u1EBF\u1EC5\u1EC3\u1EBD\u0113\u1E15\u1E17\u0115\u0117\u00EB\u1EBB\u011B\u0205\u0207\u1EB9\u1EC7\u0229\u1E1D\u0119\u1E19\u1E1B\u0247\u025B\u01DD'},
        {'base':'f', 'letters':'\u0066\u24D5\uFF46\u1E1F\u0192\uA77C'},
        {'base':'g', 'letters':'\u0067\u24D6\uFF47\u01F5\u011D\u1E21\u011F\u0121\u01E7\u0123\u01E5\u0260\uA7A1\u1D79\uA77F'},
        {'base':'h', 'letters':'\u0068\u24D7\uFF48\u0125\u1E23\u1E27\u021F\u1E25\u1E29\u1E2B\u1E96\u0127\u2C68\u2C76\u0265'},
        {'base':'hv','letters':'\u0195'},
        {'base':'i', 'letters':'\u0069\u24D8\uFF49\u00EC\u00ED\u00EE\u0129\u012B\u012D\u00EF\u1E2F\u1EC9\u01D0\u0209\u020B\u1ECB\u012F\u1E2D\u0268\u0131'},
        {'base':'j', 'letters':'\u006A\u24D9\uFF4A\u0135\u01F0\u0249'},
        {'base':'k', 'letters':'\u006B\u24DA\uFF4B\u1E31\u01E9\u1E33\u0137\u1E35\u0199\u2C6A\uA741\uA743\uA745\uA7A3'},
        {'base':'l', 'letters':'\u006C\u24DB\uFF4C\u0140\u013A\u013E\u1E37\u1E39\u013C\u1E3D\u1E3B\u017F\u0142\u019A\u026B\u2C61\uA749\uA781\uA747'},
        {'base':'lj','letters':'\u01C9'},
        {'base':'m', 'letters':'\u006D\u24DC\uFF4D\u1E3F\u1E41\u1E43\u0271\u026F'},
        {'base':'n', 'letters':'\u006E\u24DD\uFF4E\u01F9\u0144\u00F1\u1E45\u0148\u1E47\u0146\u1E4B\u1E49\u019E\u0272\u0149\uA791\uA7A5'},
        {'base':'nj','letters':'\u01CC'},
        {'base':'o', 'letters':'\u006F\u24DE\uFF4F\u00F2\u00F3\u00F4\u1ED3\u1ED1\u1ED7\u1ED5\u00F5\u1E4D\u022D\u1E4F\u014D\u1E51\u1E53\u014F\u022F\u0231\u00F6\u022B\u1ECF\u0151\u01D2\u020D\u020F\u01A1\u1EDD\u1EDB\u1EE1\u1EDF\u1EE3\u1ECD\u1ED9\u01EB\u01ED\u00F8\u01FF\u0254\uA74B\uA74D\u0275'},
          {'base':'oi','letters':'\u01A3'},
        {'base':'ou','letters':'\u0223'},
        {'base':'oo','letters':'\uA74F'},
        {'base':'p','letters':'\u0070\u24DF\uFF50\u1E55\u1E57\u01A5\u1D7D\uA751\uA753\uA755'},
        {'base':'q','letters':'\u0071\u24E0\uFF51\u024B\uA757\uA759'},
        {'base':'r','letters':'\u0072\u24E1\uFF52\u0155\u1E59\u0159\u0211\u0213\u1E5B\u1E5D\u0157\u1E5F\u024D\u027D\uA75B\uA7A7\uA783'},
        {'base':'s','letters':'\u0073\u24E2\uFF53\u00DF\u015B\u1E65\u015D\u1E61\u0161\u1E67\u1E63\u1E69\u0219\u015F\u023F\uA7A9\uA785\u1E9B'},
        {'base':'t','letters':'\u0074\u24E3\uFF54\u1E6B\u1E97\u0165\u1E6D\u021B\u0163\u1E71\u1E6F\u0167\u01AD\u0288\u2C66\uA787'},
        {'base':'tz','letters':'\uA729'},
        {'base':'u','letters': '\u0075\u24E4\uFF55\u00F9\u00FA\u00FB\u0169\u1E79\u016B\u1E7B\u016D\u00FC\u01DC\u01D8\u01D6\u01DA\u1EE7\u016F\u0171\u01D4\u0215\u0217\u01B0\u1EEB\u1EE9\u1EEF\u1EED\u1EF1\u1EE5\u1E73\u0173\u1E77\u1E75\u0289'},
        {'base':'v','letters':'\u0076\u24E5\uFF56\u1E7D\u1E7F\u028B\uA75F\u028C'},
        {'base':'vy','letters':'\uA761'},
        {'base':'w','letters':'\u0077\u24E6\uFF57\u1E81\u1E83\u0175\u1E87\u1E85\u1E98\u1E89\u2C73'},
        {'base':'x','letters':'\u0078\u24E7\uFF58\u1E8B\u1E8D'},
        {'base':'y','letters':'\u0079\u24E8\uFF59\u1EF3\u00FD\u0177\u1EF9\u0233\u1E8F\u00FF\u1EF7\u1E99\u1EF5\u01B4\u024F\u1EFF'},
        {'base':'z','letters':'\u007A\u24E9\uFF5A\u017A\u1E91\u017C\u017E\u1E93\u1E95\u01B6\u0225\u0240\u2C6C\uA763'}
      ];

      var diacritics_map = {};
      for (var i=0; i < default_diacritics_removal_map.length; i++){
        var letters = default_diacritics_removal_map [i].letters;
        for (var j = 0; j < letters.length; j++){
          diacritics_map[letters[j]] = default_diacritics_removal_map [i].base;
        }
      }
      return diacritics_map;
    }

    function remove_accents (str) {
      var diacritics_map = get_diacritics_removal_map();
      return str.replace(/[^\u0000-\u007E]/g, function(a) {
        return diacritics_map[a] || a;
      });
    }
  }

	window.mailpn_main_message_animate = function (){
		$('#mailpn-bar').css('width', '1%');
		$('#mailpn-bar').animate({
      'width': '100%', 
    }, 6000);
  }

	window.mailpn_get_main_message = function (mailpn_main_message_new_content, mailpn_message_type){
		var mailpn_main_message_timeout;

		mailpn_main_message_animate();
		clearTimeout(mailpn_main_message_timeout);
    var mailpn_main_message = $('#mailpn-main-message');
    
    // Limpiar clases de tipo anterior
    mailpn_main_message.removeClass('mailpn-message-success mailpn-message-error mailpn-message-warning');
    
    // Agregar clase según el tipo de mensaje
    if (mailpn_message_type === 'error') {
      mailpn_main_message.addClass('mailpn-message-error');
    } else if (mailpn_message_type === 'success') {
      mailpn_main_message.addClass('mailpn-message-success');
    } else if (mailpn_message_type === 'warning') {
      mailpn_main_message.addClass('mailpn-message-warning');
    }
    
    mailpn_main_message.find('#mailpn-main-message-span').html(mailpn_main_message_new_content);
    mailpn_main_message.css('right', '-500px');
    mailpn_main_message.css('display', 'block');

    $(mailpn_main_message).animate({
      'right': 0,
    }, 1000);

    // Ajustar tiempo de visualización según el tipo de mensaje
    var display_time = 5000; // Default
    if (mailpn_message_type === 'error') {
      display_time = 8000; // Mostrar errores por más tiempo
    } else if (mailpn_message_type === 'success') {
      display_time = 4000; // Mostrar éxitos por menos tiempo
    }

    mailpn_main_message_timeout = setTimeout(function(){
    	if (mailpn_main_message.is(":visible")) {
      	mailpn_main_message.fadeOut('slow');
    	}
    }, display_time);
  }

  window.mailpn_form_update = function (){
    $('.mailpn-field[data-mailpn-parent-option]').closest('.mailpn-input-wrapper').addClass('mailpn-display-none');

    $('.mailpn-field[data-mailpn-parent~="this"]').each(function(index_parent, element_parent) {
      var parent_this = $(this);

      $('.mailpn-field[data-mailpn-parent~=' + parent_this.attr('id') + ']').each(function(index, element) {
        if (parent_this.hasClass('mailpn-checkbox')) {
          if (parent_this.is(':checked') && $(this).attr('data-mailpn-parent-option') == 'on') {
            $(this).closest('.mailpn-input-wrapper').removeClass('mailpn-display-none');
          }
        }else{
          if (parent_this.val() == $(this).attr('data-mailpn-parent-option')) {
            $(this).closest('.mailpn-input-wrapper').removeClass('mailpn-display-none');
          }
        }
      });
    });
  }

  $(document).ready(function() {
    if ($('.mailpn-countdown').length) {
      $('.mailpn-countdown').each(function() {
        var mailpn_countdown = $(this);
        var mailpn_counter = mailpn_countdown.find('.mailpn-countdown-counter');
        var days = mailpn_countdown.find('.mailpn-countdown-days .mailpn-counter');
        var hours = mailpn_countdown.find('.mailpn-countdown-hours .mailpn-counter');
        var minutes = mailpn_countdown.find('.mailpn-countdown-minutes .mailpn-counter');
        var seconds = mailpn_countdown.find('.mailpn-countdown-seconds .mailpn-counter');
        var until = parseInt(mailpn_counter.attr('data-mailpn-until'), 10);

        var updateTime = function() {
          var now = Math.round((+new Date()) / 1000);

          /*const dt = new Date();
          var now = Math.round((+new Date(dt.toLocaleString('en-US', { timeZone: 'America/Los_Angeles' }))) / 1000);*/

          if(until <= now) {
            mailpn_countdown.find('.mailpn-countdown-over').fadeIn('slow');
            mailpn_countdown.find('.mailpn-countdown-counters, .mailpn-countdown-title').fadeOut('fast');
            clearInterval(interval);
            setTimeout(function() {document.location.reload(true);}, 10000);
          }

          var left = until - now;
          seconds_new = left % 60;
          if (seconds.text() != seconds_new) {
            seconds.animate({
              opacity: 0,
              fontSize: '2em'
            }, 500, function() {
              seconds.css('opacity', 1);
              seconds.css('font-size', '1em');
            })
          }
          seconds.text(seconds_new);

          left = Math.floor(left / 60);
          minutes_new = left % 60;
          if (minutes.text() != minutes_new) {
            minutes.animate({
              opacity: 0,
              fontSize: '2em'
            }, 500, function() {
              minutes.css('opacity', 1);
              minutes.css('font-size', '1em');
            })
          }
          minutes.text(minutes_new);

          left = Math.floor(left / 60);
          hours_new = left % 24;
          if (hours.text() != hours_new) {
            hours.animate({
              opacity: 0,
              fontSize: '2em'
            }, 500, function() {
              hours.css('opacity', 1);
              hours.css('font-size', '1em');
            })
          }
          hours.text(hours_new);

          left = Math.floor(left / 24);
          days_new = left;
          if (days.text() != days_new) {
            days.animate({
              opacity: 0,
              fontSize: '2em'
            }, 500, function() {
              days.css('opacity', 1);
              days.css('font-size', '1em');
            })
          }
          days.text(days_new);
        };

        var interval = setInterval(updateTime, 1000);

        $(window).load(function() {
          mailpn_countdown.find('.mailpn-loader').fadeOut('fast');
          mailpn_countdown.find('#mailpn-countdown').fadeIn('slow');
        });
      });
    }
    
    if($('.mailpn-reload-page').length) {
      $(document).on('click','.mailpn-reload-page',function(e){
        e.preventDefault();
        location.reload();
      });
    }

    if($('.mailpn-close-icon').length){
      $(document).on('click','.mailpn-close-icon',function(e){
        e.preventDefault();
        $(this).closest('div').fadeOut('slow');
      });
    }

    if($('.mailpn-popup-close').length){
      $(document).on('click', '.mailpn-popup-close', function(e){
        e.preventDefault();
        MAILPN_Popups.close();
      });
    }

    if($('.mailpn-popup-open').length){
      $(document).on('click', '.mailpn-popup-open', function(e){
        e.preventDefault();
        MAILPN_Popups.open($('#' + $(this).attr('data-mailpn-popup-id')));
      });
    }

    if($('.mailpn-menu-more-btn').length){
      $(document).on('click', '.mailpn-menu-more-btn', function(e){
        $(this).siblings('.mailpn-menu-more').fadeToggle('fast').toggleClass('mailpn-active');
        $('.mailpn-menu-more-overlay').fadeToggle();
      });

      $(document).on('click', '.mailpn-menu-more-overlay', function(e){
        $('.mailpn-menu-more.mailpn-active').fadeOut('slow').removeClass('mailpn-active');
        $('.mailpn-menu-more-overlay').fadeOut('fast');
      });

      $(document).on('keyup', function(e){
        if (e.keyCode == 27) {
          $('.mailpn-menu-more.mailpn-active').fadeOut('slow').removeClass('mailpn-active');
          $('.mailpn-menu-more-overlay').fadeOut('fast');
        }
      });
    }

    if($('.mailpn-list-more-btn').length){
      $(document).on('click', '.mailpn-list-more-btn', function(e){
        $(this).siblings('.mailpn-list-more').fadeToggle('fast').toggleClass('mailpn-active');
        $('.mailpn-menu-more-overlay').fadeToggle();
      });

      $(document).on('click', '.mailpn-menu-more-overlay', function(e){
        $('.mailpn-list-more.mailpn-active').fadeOut('slow').removeClass('mailpn-active');
        $('.mailpn-menu-more-overlay').fadeOut('fast');
      });

      $(document).on('keyup', function(e){
        if (e.keyCode == 27) {
          $('.mailpn-list-more.mailpn-active').fadeOut('slow').removeClass('mailpn-active');
          $('.mailpn-menu-more-overlay').fadeOut('fast');
        }
      });
    }

    if (typeof mailpn_notice !== 'undefined' && mailpn_notice.notice != '') {
      $(window).on('load', function(e) {
        MAILPN_Popups.open($('#mailpn-popup-notice'));
      });
    }

    if (mailpn_action.action != '') {
      if (mailpn_action.btn_id != '') {
        $(window).on('load', function(e) {
          $('#' + mailpn_action.btn_id).click();
        });
      }

      if (mailpn_action.popup != '') {
        $(window).on('load', function(e) {
          var isLoggedIn = $('body').hasClass('mailpn-body-logged-in');
          var requestedTab = mailpn_action.tab;

          if (requestedTab === 'register' && isLoggedIn) {
            return;
          }

          MAILPN_Popups.open($('#' + mailpn_action.popup));

          if (requestedTab && requestedTab != '') {
            $('.userspn-tab-links[data-userspn-id="userspn-tab-' + requestedTab + '"]').click();
            $('#userspn-' + requestedTab + ' input#userspn_email').focus();
          }else{
            $('.userspn-tab-links[data-userspn-id="userspn-tab-login"]').click();
            $('#userspn-login input#user_login').focus();
          }
        });
      }
	}
	
	// WooCommerce cart tracking
	if (typeof wc_add_to_cart_params !== 'undefined') {
		$(document.body).on('added_to_cart', function(event, fragments, cart_hash, $button) {
			mailpn_update_cart_timestamp();
		});
		
		$(document.body).on('removed_from_cart', function(event, fragments, cart_hash, $button) {
			mailpn_update_cart_timestamp();
		});
		
		$(document.body).on('cart_item_quantity_updated', function(event, fragments, cart_hash, $button) {
			mailpn_update_cart_timestamp();
		});
	}
	
	// Function to update cart timestamp
	function mailpn_update_cart_timestamp() {
		if (typeof ajaxurl !== 'undefined') {
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'mailpn_update_cart_timestamp',
					nonce: mailpn_ajax.mailpn_user_nonce || mailpn_ajax.nonce || mailpn_ajax.mailpn_ajax_nonce
				},
				success: function(response) {
					// Cart timestamp updated
				}
			});
		}
	}
	
	// Update cart timestamp on page load if user is logged in
	$(document).ready(function() {
		if (typeof wc_cart_fragments_params !== 'undefined' && wc_cart_fragments_params.is_user_logged_in) {
			mailpn_update_cart_timestamp();
		}
	});
  });

  $(document).on('click', '.mailpn-btn-copy', function(e) {
    e.preventDefault();
    var textToCopy = $($(this).attr('data-mailpn-copy-content')).text();
    
    // Try using the modern Clipboard API first
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(textToCopy)
        .then(() => {
          mailpn_get_main_message(mailpn_i18n.copied);
        })
        .catch(() => {
          // Fallback for when clipboard API fails
          fallback_copy_text_to_clipboard(textToCopy);
        });
    } else {
      // Fallback for older browsers
      fallback_copy_text_to_clipboard(textToCopy);
    }
  });
})(jQuery);

// Floating queue status button
(function($) {
  'use strict';

  // Function to render queue popup content
  window.mailpn_render_queue_popup_content = function(result) {
    var popup_content = '<div class="mailpn-global-queue-popup">';
    popup_content += '<h3><i class="material-icons-outlined">assessment</i>' + (mailpn_i18n.queue_status || 'Queue Status') + '</h3>';

    // Status badge
    if (result.is_paused) {
      popup_content += '<div class="mailpn-queue-status mailpn-status-paused-badge">';
      popup_content += '<div>';
      popup_content += '<i class="material-icons-outlined">pause_circle</i> ';
      popup_content += '</div>';
      popup_content += '<div>';
      popup_content += '<strong>' + (mailpn_i18n.paused || 'Paused') + '</strong>';
      if (result.paused_by_errors) {
        popup_content += '<p>' + (mailpn_i18n.paused_by_errors_msg || 'Paused due to consecutive errors') + '</p>';
      } else if (result.hit_daily_limit) {
        popup_content += '<p>' + (mailpn_i18n.paused_daily_limit || 'Paused due to daily limit') + '</p>';
        if (result.resume_tomorrow) {
          popup_content += '<p class="mailpn-mt-8-text"><i class="material-icons-outlined mailpn-icon-16-middle">schedule</i> ';
          popup_content += (mailpn_i18n.resume_at || 'Will resume at') + ': <strong>' + mailpn_esc_html(result.resume_tomorrow) + '</strong></p>';
        }
      } else if (result.paused_daily_limit) {
        popup_content += '<p>' + (mailpn_i18n.paused_daily_limit || 'Paused due to daily limit') + '</p>';
      }
      popup_content += '</div>';
      popup_content += '</div>';
    } else if (result.is_active) {
      popup_content += '<div class="mailpn-queue-status mailpn-status-active-badge">';
      popup_content += '<div>';
      popup_content += '<i class="material-icons-outlined">check_circle</i> ';
      popup_content += '</div>';
      popup_content += '<div>';
      popup_content += '<strong>' + (mailpn_i18n.active || 'Active') + '</strong>';
      popup_content += '<p>' + (mailpn_i18n.processing_queue || 'Processing queue') + '</p>';
      popup_content += '</div>';
      popup_content += '</div>';
    }

    // Statistics
    popup_content += '<div class="mailpn-queue-section">';
    popup_content += '<h4>' + (mailpn_i18n.statistics || 'Statistics') + '</h4>';
    popup_content += '<ul class="mailpn-queue-stats">';
    popup_content += '<li><strong>' + (mailpn_i18n.total_pending || 'Total pending') + '</strong><div class="mailpn-queue-stat-value">' + mailpn_esc_html(result.total_pending) + '</div></li>';
    popup_content += '<li><strong>' + (mailpn_i18n.sent_today || 'Sent today') + '</strong><div class="mailpn-queue-stat-value">' + mailpn_esc_html(result.mails_sent_today) + ' / ' + mailpn_esc_html(result.daily_limit) + '</div></li>';
    popup_content += '<li><strong>' + (mailpn_i18n.rate_limit || 'Rate limit') + '</strong><div class="mailpn-queue-stat-value">' + mailpn_esc_html(result.rate_limit) + ' / 10min</div></li>';
    popup_content += '</ul>';
    popup_content += '</div>';

    // Templates in queue
    if (result.templates_in_queue.length > 0) {
      popup_content += '<div class="mailpn-queue-section">';
      popup_content += '<h4>' + (mailpn_i18n.templates_in_queue || 'Templates in Queue') + '</h4>';
      popup_content += '<ul class="mailpn-queue-templates-list">';
      result.templates_in_queue.forEach(function(template) {
        popup_content += '<li>';
        popup_content += '<strong>' + mailpn_esc_html(template.title) + '</strong>';
        popup_content += '<span class="mailpn-template-pending">' + mailpn_esc_html(template.pending) + ' ' + (mailpn_i18n.pending || 'pending') + '</span>';
        if (template.scheduled_start) {
          popup_content += '<span class="mailpn-template-scheduled"><i class="material-icons-outlined mailpn-icon-16-middle">schedule</i> ' + (mailpn_i18n.scheduled_for || 'Scheduled for') + ' ' + mailpn_esc_html(template.scheduled_start) + '</span>';
        }
        popup_content += '</li>';
      });
      popup_content += '</ul>';
      popup_content += '</div>';
    }

    // Next batch
    if (result.next_batch.length > 0) {
      popup_content += '<div class="mailpn-queue-section">';

      // Group by date (today vs tomorrow vs scheduled) and then by batch
      var todayBatches = {};
      var tomorrowBatches = {};
      var scheduledBatches = {};

      result.next_batch.forEach(function(item) {
        var batches;
        if (item.is_scheduled) {
          batches = scheduledBatches;
        } else if (item.sends_tomorrow) {
          batches = tomorrowBatches;
        } else {
          batches = todayBatches;
        }
        var key = item.estimated_send_formatted;

        if (!batches[key]) {
          batches[key] = {
            items: [],
            time: item.estimated_send_formatted,
            batch_number: item.batch_number,
            sends_tomorrow: item.sends_tomorrow,
            is_scheduled: item.is_scheduled,
            scheduled_start: item.scheduled_start
          };
        }
        batches[key].items.push(item);
      });

      // Display today's batches first
      var todayKeys = Object.keys(todayBatches);
      if (todayKeys.length > 0) {
        todayKeys.forEach(function(key, index) {
          var batch = todayBatches[key];
          var batchLabel = index === 0 && !result.hit_daily_limit ?
            (mailpn_i18n.sending_now || 'Sending now') :
            (mailpn_i18n.batch || 'Batch') + ' ' + (index + 1);

          popup_content += '<div class="mailpn-batch-group">';
          popup_content += '<h4 class="mailpn-batch-title">';
          popup_content += '<span>' + batchLabel + '</span>';
          popup_content += '<span class="mailpn-batch-time">';
          popup_content += '<i class="material-icons-outlined">schedule</i> ';
          popup_content += mailpn_esc_html(batch.time);
          popup_content += '</span>';
          popup_content += '</h4>';

          popup_content += '<ul class="mailpn-queue-pending-list">';
          batch.items.forEach(function(item) {
            popup_content += '<li>';
            popup_content += '<div class="mailpn-queue-item-info">';
            popup_content += '<strong>#' + mailpn_esc_html(item.user_id) + ' ' + mailpn_esc_html(item.name) + '</strong>';
            popup_content += '<span class="mailpn-user-email">' + mailpn_esc_html(item.email) + '</span>';
            popup_content += '<span class="mailpn-template-tag">' + mailpn_esc_html(item.template_title) + '</span>';
            popup_content += '</div>';
            popup_content += '<button class="mailpn-btn-remove-from-queue" data-mail-id="' + mailpn_esc_attr(item.template_id) + '" data-user-id="' + mailpn_esc_attr(item.user_id) + '">';
            popup_content += '<i class="material-icons-outlined">delete</i>';
            popup_content += '</button>';
            popup_content += '</li>';
          });
          popup_content += '</ul>';
          popup_content += '</div>';
        });
      }

      // Display tomorrow's batches
      var tomorrowKeys = Object.keys(tomorrowBatches);
      if (tomorrowKeys.length > 0) {
        tomorrowKeys.forEach(function(key, index) {
          var batch = tomorrowBatches[key];
          var batchLabel = index === 0 ?
            (mailpn_i18n.sending_tomorrow || 'Sending tomorrow') :
            (mailpn_i18n.batch || 'Batch') + ' ' + (index + 1) + ' (' + (mailpn_i18n.sending_tomorrow || 'tomorrow') + ')';

          popup_content += '<div class="mailpn-batch-group mailpn-batch-tomorrow">';
          popup_content += '<h4 class="mailpn-batch-title">';
          popup_content += '<span>' + batchLabel + '</span>';
          popup_content += '<span class="mailpn-batch-time">';
          popup_content += '<i class="material-icons-outlined">schedule</i> ';
          popup_content += mailpn_esc_html(batch.time);
          popup_content += '</span>';
          popup_content += '</h4>';

          popup_content += '<ul class="mailpn-queue-pending-list">';
          batch.items.forEach(function(item) {
            popup_content += '<li>';
            popup_content += '<div class="mailpn-queue-item-info">';
            popup_content += '<strong>#' + mailpn_esc_html(item.user_id) + ' ' + mailpn_esc_html(item.name) + '</strong>';
            popup_content += '<span class="mailpn-user-email">' + mailpn_esc_html(item.email) + '</span>';
            popup_content += '<span class="mailpn-template-tag">' + mailpn_esc_html(item.template_title) + '</span>';
            popup_content += '</div>';
            popup_content += '<button class="mailpn-btn-remove-from-queue" data-mail-id="' + mailpn_esc_attr(item.template_id) + '" data-user-id="' + mailpn_esc_attr(item.user_id) + '">';
            popup_content += '<i class="material-icons-outlined">delete</i>';
            popup_content += '</button>';
            popup_content += '</li>';
          });
          popup_content += '</ul>';
          popup_content += '</div>';
        });
      }

      // Display scheduled batches (templates with a future start time)
      var scheduledKeys = Object.keys(scheduledBatches);
      if (scheduledKeys.length > 0) {
        scheduledKeys.forEach(function(key) {
          var batch = scheduledBatches[key];
          var batchLabel = (mailpn_i18n.scheduled_for || 'Scheduled for') + ' ' + mailpn_esc_html(batch.scheduled_start);

          popup_content += '<div class="mailpn-batch-group mailpn-batch-scheduled">';
          popup_content += '<h4 class="mailpn-batch-title">';
          popup_content += '<span>' + batchLabel + '</span>';
          popup_content += '<span class="mailpn-batch-time">';
          popup_content += '<i class="material-icons-outlined">event</i> ';
          popup_content += mailpn_esc_html(batch.time);
          popup_content += '</span>';
          popup_content += '</h4>';

          popup_content += '<ul class="mailpn-queue-pending-list">';
          batch.items.forEach(function(item) {
            popup_content += '<li>';
            popup_content += '<div class="mailpn-queue-item-info">';
            popup_content += '<strong>#' + mailpn_esc_html(item.user_id) + ' ' + mailpn_esc_html(item.name) + '</strong>';
            popup_content += '<span class="mailpn-user-email">' + mailpn_esc_html(item.email) + '</span>';
            popup_content += '<span class="mailpn-template-tag">' + mailpn_esc_html(item.template_title) + '</span>';
            popup_content += '</div>';
            popup_content += '<button class="mailpn-btn-remove-from-queue" data-mail-id="' + mailpn_esc_attr(item.template_id) + '" data-user-id="' + mailpn_esc_attr(item.user_id) + '">';
            popup_content += '<i class="material-icons-outlined">delete</i>';
            popup_content += '</button>';
            popup_content += '</li>';
          });
          popup_content += '</ul>';
          popup_content += '</div>';
        });
      }

      popup_content += '</div>';

      // Add "Load more" button if there are more items
      if (result.has_more_items) {
        popup_content += '<div class="mailpn-queue-load-more-section">';
        popup_content += '<p class="mailpn-queue-showing-info">';
        popup_content += (mailpn_i18n.showing || 'Showing') + ' ' + result.next_batch_shown + ' ' + (mailpn_i18n.of || 'of') + ' ' + result.total_pending + ' ' + (mailpn_i18n.pending_emails || 'pending emails');
        popup_content += '</p>';
        popup_content += '<button class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-btn-load-more-queue" data-current-multiplier="' + result.preview_multiplier + '">';
        popup_content += (mailpn_i18n.load_more || 'Load more');
        popup_content += '</button>';
        popup_content += '</div>';
      }
    }

    popup_content += '<div class="mailpn-popup-buttons">';

    // Add pause/resume button
    if (result.is_paused) {
      popup_content += '<button class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-btn-resume-queue-popup" data-source="global-popup">';
      popup_content += '<i class="material-icons-outlined">play_arrow</i> ';
      popup_content += (mailpn_i18n.resume_queue || 'Resume Queue');
      popup_content += '</button>';
    } else if (result.is_active) {
      popup_content += '<button class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-btn-pause-queue-popup" data-source="global-popup">';
      popup_content += '<i class="material-icons-outlined">pause</i> ';
      popup_content += (mailpn_i18n.pause_queue || 'Pause Queue');
      popup_content += '</button>';
    }

    popup_content += '<button class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-btn-close-global-queue">' + (mailpn_i18n.close || 'Close') + '</button>';
    popup_content += '</div>';
    popup_content += '</div>';

    return popup_content;
  };

  $(document).on('click', '#mailpn-open-queue-status', function(e) {
    e.preventDefault();

    // Show loading state
    var btn = $(this);
    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    // Use stored multiplier if available, otherwise default to undefined (server will use 3)
    var previewMultiplier = window.mailpn_preview_multiplier || undefined;

    var ajaxData = {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_get_global_queue_status',
      mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
    };

    if (previewMultiplier) {
      ajaxData.preview_multiplier = previewMultiplier;
    }

    $.post(mailpn_ajax.ajax_url, ajaxData, function(response) {
      btn.prop('disabled', false).html(originalHTML);

      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        alert('Error loading queue status');
        return;
      }

      // Build popup content using shared rendering function
      var popup_content = window.mailpn_render_queue_popup_content(result);

      // Show popup using MAILPN_Popups
      var popup_id = 'mailpn-global-queue-popup';
      var full_popup_html = '<div id="' + popup_id + '" class="mailpn-popup mailpn-global-queue-popup-wrapper mailpn-popup-size-medium">' +
        '<div class="mailpn-popup-content">' + popup_content + '</div>' +
        '</div>';

      $('#' + popup_id).remove();
      $('body').append(full_popup_html);

      if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.open) {
        MAILPN_Popups.open(popup_id);
      } else {
        $('#' + popup_id).show();
        if (!$('.mailpn-popup-overlay').length) {
          $('body').append('<div class="mailpn-popup-overlay"></div>');
          $('.mailpn-popup-overlay').fadeIn('fast');
        }
      }

      // Scroll to the first new item if we're loading more
      if (window.mailpn_scroll_to_item !== undefined) {
        setTimeout(function() {
          var allItems = $('.mailpn-queue-pending-list li');
          var targetIndex = window.mailpn_scroll_to_item;

          if (allItems.length > targetIndex) {
            var targetItem = allItems.eq(targetIndex);
            if (targetItem.length) {
              // Find the popup content wrapper to scroll
              var popupContent = $('#' + popup_id).find('.mailpn-popup-content');
              if (popupContent.length) {
                var itemOffsetTop = targetItem.position().top;
                var popupScrollTop = popupContent.scrollTop();
                var targetScrollTop = popupScrollTop + itemOffsetTop - 100; // 100px offset from top

                popupContent.animate({
                  scrollTop: targetScrollTop
                }, 400);
              }
            }
          }

          // Clear the scroll target
          window.mailpn_scroll_to_item = undefined;
        }, 100); // Small delay to ensure DOM is fully rendered
      }
    }).fail(function() {
      btn.prop('disabled', false).html(originalHTML);
      alert('Network error');
    });
  });

  // Close popup
  $(document).on('click', '.mailpn-btn-close-global-queue', function(e) {
    e.preventDefault();
    if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
      MAILPN_Popups.close();
    }
  });

  // Resume queue from global popup
  $(document).on('click', '.mailpn-btn-resume-queue-popup', function(e) {
    e.preventDefault();
    var btn = $(this);

    if (!confirm(mailpn_i18n.confirm_resume_queue || 'Are you sure you want to resume the queue? Make sure you have fixed the issue that caused the errors.')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div> ' + (mailpn_i18n.resuming || 'Resuming...'));

    $.post(mailpn_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_resume_queue',
      mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        alert('Error resuming queue');
        btn.prop('disabled', false).html(originalHTML);
      } else {
        btn.html('<i class="material-icons-outlined">check</i> ' + (mailpn_i18n.queue_resumed || 'Queue resumed'));

        // Close popup and reload after 1 second
        setTimeout(function() {
          if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
            MAILPN_Popups.close();
          }
          location.reload();
        }, 1000);
      }
    }).fail(function() {
      alert('Network error');
      btn.prop('disabled', false).html(originalHTML);
    });
  });

  // Pause queue from global popup
  $(document).on('click', '.mailpn-btn-pause-queue-popup', function(e) {
    e.preventDefault();
    var btn = $(this);

    if (!confirm(mailpn_i18n.confirm_pause_queue || 'Are you sure you want to pause the email sending queue?')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div> ' + (mailpn_i18n.pausing || 'Pausing...'));

    $.post(mailpn_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_pause_queue',
      mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        alert('Error pausing queue');
        btn.prop('disabled', false).html(originalHTML);
      } else {
        btn.html('<i class="material-icons-outlined">check</i> ' + (mailpn_i18n.queue_paused || 'Queue paused'));

        // Close popup and reload after 1 second
        setTimeout(function() {
          if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
            MAILPN_Popups.close();
          }
          location.reload();
        }, 1000);
      }
    }).fail(function() {
      alert('Network error');
      btn.prop('disabled', false).html(originalHTML);
    });
  });

  // Load more queue items
  $(document).on('click', '.mailpn-btn-load-more-queue', function(e) {
    e.preventDefault();
    var btn = $(this);
    var currentMultiplier = parseInt(btn.data('current-multiplier')) || 3;
    var newMultiplier = currentMultiplier + 3; // Load 3 more batches each time

    // Count current number of items before loading more
    var currentItemCount = $('.mailpn-queue-pending-list li').length;

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div> ' + (mailpn_i18n.loading || 'Loading...'));

    $.post(mailpn_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_get_global_queue_status',
      mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
      preview_multiplier: newMultiplier
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        alert('Error loading more items');
        btn.prop('disabled', false).html(originalHTML);
      } else {
        // Update the popup content with new data (using the same rendering logic)
        var popup_content = mailpn_render_queue_popup_content(result);

        // Replace the content
        $('#mailpn-global-queue-popup .mailpn-popup-content').html(popup_content);

        // Scroll to the first new item
        setTimeout(function() {
          var allItems = $('.mailpn-queue-pending-list li');
          var targetIndex = currentItemCount;

          if (allItems.length > targetIndex) {
            var targetItem = allItems.eq(targetIndex);
            if (targetItem.length) {
              // Get the popup content wrapper
              var popupContent = $('#mailpn-global-queue-popup');

              // Scroll to the target item
              targetItem[0].scrollIntoView({
                behavior: 'smooth',
                block: 'start'
              });

              // Adjust scroll position to add some padding at the top
              setTimeout(function() {
                var currentScroll = popupContent.scrollTop();
                popupContent.scrollTop(currentScroll - 100);
              }, 100);
            }
          }
        }, 100);
      }
    }).fail(function() {
      alert('Network error');
      btn.prop('disabled', false).html(originalHTML);
    });
  });

  // Reset preview multiplier when popup closes
  $(document).on('click', '.mailpn-popup-close, .mailpn-popup-close-wrapper, .mailpn-popup-overlay', function(e) {
    // Reset the multiplier and scroll position so next time it starts from default
    window.mailpn_preview_multiplier = undefined;
    window.mailpn_scroll_to_item = undefined;
  });

  // Remove item from queue
  $(document).on('click', '.mailpn-btn-remove-from-queue', function(e) {
    e.preventDefault();
    var btn = $(this);
    var mailId = btn.data('mail-id');
    var userId = btn.data('user-id');

    if (!confirm(mailpn_i18n.confirm_remove_from_queue || 'Are you sure you want to remove this email from the queue?')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    $.post(mailpn_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_remove_from_queue',
      mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
      mail_id: mailId,
      user_id: userId
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        alert('Error removing from queue');
        btn.prop('disabled', false).html(originalHTML);
      } else {
        // Remove the item from the UI with animation
        btn.closest('li').fadeOut(300, function() {
          $(this).remove();
          // Reload queue status to update counts
          $('#mailpn-open-queue-status').trigger('click');
        });
      }
    }).fail(function() {
      alert('Network error');
      btn.prop('disabled', false).html(originalHTML);
    });
  });

})(jQuery);
