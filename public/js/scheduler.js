//Shared code for the room and staff calendars. The original used the Kendo UI Scheduler, which is now a
//commercial product; this uses FullCalendar (MIT licensed) with the same data: Start and End are Eastern
//wall-clock times ("2026-12-14 09:00:00"), and repeating events have an RRULE in RecurrenceRule.
//
//The server expands repeating events, so the calendars only ever see single occurrences. Each one carries
//its event's id, and for a repeating event an "occurrence" key and the series' own SeriesStart/SeriesEnd.
var CAEScheduler = (function ($, _) {
  'use strict';

  //Every calendar shows Eastern time, whatever time zone the computer viewing it is in.
  var ZONE = 'America/Detroit';

  var WEEKDAYS = [
    {code: 'SU', label: 'Sun'}, {code: 'MO', label: 'Mon'}, {code: 'TU', label: 'Tue'}, {code: 'WE', label: 'Wed'},
    {code: 'TH', label: 'Thu'}, {code: 'FR', label: 'Fri'}, {code: 'SA', label: 'Sat'}
  ];

  //Kendo's colors for the two kinds of room booking (the Attendee column).
  var ROOM_TYPES = {1: {name: 'Class', color: '#eeb111'}, 2: {name: 'Event', color: '#bc9b6a'}};
  var UNAVAILABLE_COLOR = '#AAAAAA';

  var editorTemplate = null;

  // ---- Wall-clock times -------------------------------------------------------------------------

  //"2026-12-14T09:00:00-05:00" (as FullCalendar gives it) -> "2026-12-14 09:00:00"
  function wall(isoString) {
    return isoString.slice(0, 19).replace('T', ' ');
  }

  //Milliseconds for a wall-clock time, counting every day as 24 hours. Only used for differences.
  function wallMs(wallClock) {
    return Date.UTC(+wallClock.slice(0, 4), +wallClock.slice(5, 7) - 1, +wallClock.slice(8, 10),
      +wallClock.slice(11, 13), +wallClock.slice(14, 16), +wallClock.slice(17, 19) || 0);
  }

  function addMinutes(wallClock, minutes) {
    return new Date(wallMs(wallClock) + minutes * 60000).toISOString().slice(0, 19).replace('T', ' ');
  }

  function minutesBetween(from, to) {
    return Math.round((wallMs(to) - wallMs(from)) / 60000);
  }

  //Today's date in Eastern time, "2026-12-14"
  function today() {
    return new Intl.DateTimeFormat('en-CA', {timeZone: ZONE, year: 'numeric', month: '2-digit', day: '2-digit'}).format(new Date());
  }

  function addDays(date, days) {
    return addMinutes(date + ' 00:00:00', days * 1440).slice(0, 10);
  }

  //"9:05am" style, as the old event template showed times
  function shortTime(wallClock) {
    var hour = +wallClock.slice(11, 13), minute = wallClock.slice(14, 16);
    return ((hour + 11) % 12 + 1) + ':' + minute + (hour < 12 ? 'am' : 'pm');
  }

  // ---- Talking to the server --------------------------------------------------------------------

  function errorMessage(xhr) {
    var json = xhr.responseJSON || {};
    if (json.errors) {
      return _.flatten(_.values(json.errors)).join('\n');
    }
    return json.message || 'The change could not be saved.';
  }

  function request(method, url, data) {
    return $.ajax({
      url: url,
      type: method,
      contentType: 'application/json',
      dataType: 'json',
      data: data ? JSON.stringify(data) : undefined
    }).fail(function (xhr) {
      alert(errorMessage(xhr));
    });
  }

  //Save the editor's values. entry is the occurrence that was clicked (null for a new event), and
  //scope says whether to change just that occurrence or the whole series.
  function saveEntry(ctx, entry, scope, payload) {
    if (!entry) {
      return request('POST', ctx.url, payload);
    }
    if (scope === 'occurrence') {
      //A new single event takes this occurrence's place, and the series skips it.
      payload.RecurrenceId = String(entry.id);
      return request('POST', ctx.url + '?occurrence=' + entry.occurrence, payload);
    }
    payload.RecurrenceId = entry.RecurrenceId;
    payload.RecurrenceException = entry.RecurrenceException;
    return request('PUT', ctx.url + '/' + entry.id, payload);
  }

  function deleteEntry(ctx, entry, scope) {
    var query = scope === 'occurrence' ? '?occurrence=' + entry.occurrence : '';
    return request('DELETE', ctx.url + '/' + entry.id + query);
  }

  // ---- Repeating events -------------------------------------------------------------------------

  //"FREQ=WEEKLY;BYDAY=MO,WE;UNTIL=20270501T235959" -> {FREQ: 'WEEKLY', BYDAY: 'MO,WE', UNTIL: ...}
  function parseRule(rule) {
    var parts = {};
    _.each((rule || '').split(';'), function (part) {
      var pair = part.split('=');
      if (pair.length === 2) {
        parts[pair[0]] = pair[1];
      }
    });
    return parts;
  }

  function weekdayOf(date) {
    return WEEKDAYS[new Date(wallMs(date + ' 00:00:00')).getUTCDay()].code;
  }

  //Fill in the Repeat fields of the editor from an event's rule.
  function showRule($form, rule, startDate) {
    var parts = parseRule(rule);
    var days = parts.BYDAY ? parts.BYDAY.split(',') : [weekdayOf(startDate)];
    $form.find('#ee-freq').val(parts.FREQ || '');
    $form.find('#ee-interval').val(parts.INTERVAL || 1);
    $form.find('.ee-weekly input').each(function () {
      this.checked = _.contains(days, this.value);
    });
    if (parts.COUNT) {
      $form.find('input[name=ee-end][value=count]').prop('checked', true);
      $form.find('#ee-count').val(parts.COUNT);
    } else if (parts.UNTIL) {
      $form.find('input[name=ee-end][value=until]').prop('checked', true);
      $form.find('#ee-until').val(parts.UNTIL.slice(0, 4) + '-' + parts.UNTIL.slice(4, 6) + '-' + parts.UNTIL.slice(6, 8));
    }
    updateRepeatFields($form);
  }

  function updateRepeatFields($form) {
    var freq = $form.find('#ee-freq').val();
    $form.find('.ee-repeat').toggle(freq !== '');
    $form.find('.ee-weekly').toggle(freq === 'WEEKLY');
    $form.find('#ee-unit').text({DAILY: 'day(s)', WEEKLY: 'week(s)', MONTHLY: 'month(s)'}[freq] || '');
  }

  //Build the rule from the Repeat fields ('' for a single event).
  function readRule($form) {
    var freq = $form.find('#ee-freq').val();
    if (!freq) {
      return '';
    }
    var rule = 'FREQ=' + freq;
    var interval = parseInt($form.find('#ee-interval').val(), 10);
    if (interval > 1) {
      rule += ';INTERVAL=' + interval;
    }
    if (freq === 'WEEKLY') {
      var days = $form.find('.ee-weekly input:checked').map(function () { return this.value; }).get();
      if (days.length === 0) {
        throw 'Choose the days of the week it repeats on.';
      }
      rule += ';BYDAY=' + days.join(',');
    }
    var end = $form.find('input[name=ee-end]:checked').val();
    if (end === 'count') {
      rule += ';COUNT=' + Math.max(1, parseInt($form.find('#ee-count').val(), 10) || 1);
    } else if (end === 'until') {
      var until = $form.find('#ee-until').val();
      if (!/^\d{4}-\d{2}-\d{2}$/.test(until)) {
        throw 'Enter the date the event stops repeating, like 2027-05-01.';
      }
      //Repeats up to the end of that day
      rule += ';UNTIL=' + until.replace(/-/g, '') + 'T235959';
    }
    return rule;
  }

  // ---- Dialogs ----------------------------------------------------------------------------------

  //Ask whether a change is for one occurrence or the whole series. callback gets 'occurrence',
  //'series', or null if the user cancels.
  function askScope(question, callback) {
    var answered = false;
    var answer = function (scope) {
      return function () {
        answered = true;
        $(this).dialog('close');
        callback(scope);
      };
    };
    $('<div class="ee-scope"></div>').text(question).dialog({
      modal: true,
      title: 'Repeating event',
      width: 430,
      resizable: false,
      buttons: [
        {text: 'Just this one', click: answer('occurrence')},
        {text: 'The whole series', click: answer('series')},
        {text: 'Cancel', click: answer(null)}
      ],
      close: function () {
        $(this).dialog('destroy').remove();
        if (!answered) {
          callback(null);
        }
      }
    });
  }

  function withTemplate(callback) {
    if (editorTemplate) {
      callback(editorTemplate);
      return;
    }
    $.ajax({url: '/template/scheduler/eventEditor.mustache', dataType: 'text', mimeType: 'text/plain', success: function (data) {
      editorTemplate = Handlebars.compile(data);
      callback(editorTemplate);
    }});
  }

  //Read the editor into the fields the server expects, or throw a message for the user.
  function readEditor($form, ctx) {
    var startDate = $form.find('#ee-start-date').val();
    var startTime = $form.find('#ee-start-time').val();
    var endDate = ctx.kind === 'room' ? startDate : $form.find('#ee-end-date').val();
    var endTime = $form.find('#ee-end-time').val();
    if (!/^\d{4}-\d{2}-\d{2}$/.test(startDate) || !/^\d{4}-\d{2}-\d{2}$/.test(endDate)) {
      throw 'Enter dates like 2026-12-14.';
    }
    if (!/^\d{2}:\d{2}$/.test(startTime) || !/^\d{2}:\d{2}$/.test(endTime)) {
      throw 'Enter a start and end time.';
    }
    var start = startDate + ' ' + startTime + ':00';
    var end = endDate + ' ' + endTime + ':00';
    if (end <= start) {
      throw ctx.kind === 'staff' ? 'The end must be after the start. For a shift that ends after midnight, set the end date to the next day.'
                                 : 'The end time must be after the start time.';
    }
    if (ctx.kind === 'room' && (startTime < ctx.dayStart || endTime > ctx.dayEnd)) {
      throw 'Rooms can be booked between ' + ctx.dayStart + ' and ' + ctx.dayEnd + '.';
    }
    if (ctx.kind === 'staff' && minutesBetween(start, end) > 1440) {
      throw 'A shift can be at most 24 hours long.';
    }

    var payload = {Start: start.replace(' ', 'T'), End: end.replace(' ', 'T'), RecurrenceRule: $form.find('#ee-freq').length ? readRule($form) : ''};
    if (ctx.kind === 'room') {
      payload.Title = $.trim($form.find('#ee-title').val()) || 'No title';
      payload.RoomId = parseInt($form.find('#ee-room').val(), 10);
      payload.Attendee = parseInt($form.find('#ee-type').val(), 10);
      payload.Host = $.trim($form.find('#ee-host').val());
    } else {
      payload.Title = '';
      payload.Employee = parseInt($form.find('#ee-employee').val(), 10);
      payload.Availability = parseInt($form.find('#ee-availability').val(), 10);
    }
    return payload;
  }

  //Show the add/edit dialog. data holds the values to show; onSave gets the new values and returns
  //the ajax request, and onDelete (if given) returns the delete request.
  function openEditor(ctx, title, data, occurrenceOnly, onSave, onDelete) {
    withTemplate(function (template) {
      var $dialog = $('<div class="ee-dialog"></div>').html(template({
        room: ctx.kind === 'room',
        staff: ctx.kind === 'staff',
        Title: data.Title,
        Host: data.Host,
        isClass: Number(data.Attendee) !== 2,
        unavailable: Number(data.Availability) === 1,
        rooms: _.map(ctx.rooms, function (room) { return {id: room.id, name: room.name, selected: room.id === Number(data.RoomId)}; }),
        people: _.map(ctx.people, function (person) { return {id: person.id, fullname: person.fullname, selected: person.id === Number(data.Employee)}; }),
        startDate: data.Start.slice(0, 10),
        startTime: data.Start.slice(11, 16),
        endDate: data.End.slice(0, 10),
        endTime: data.End.slice(11, 16),
        occurrenceOnly: occurrenceOnly,
        weekdays: WEEKDAYS,
        defaultUntil: ctx.defaultUntil || data.Start.slice(0, 10)
      }));
      var $form = $dialog.find('form');

      $form.find('.ee-date').datepicker({dateFormat: 'yy-mm-dd'});
      //A room booking is on one day, so its end date follows the start date.
      $form.find('#ee-start-date').on('change', function () {
        if (ctx.kind === 'room') {
          $form.find('#ee-end-date').val(this.value);
        }
      });
      $form.find('#ee-freq').on('change', function () { updateRepeatFields($form); });
      showRule($form, data.RecurrenceRule, data.Start.slice(0, 10));

      var busy = false;
      var finish = function (requestOrNull) {
        if (!requestOrNull || busy) {
          return;
        }
        busy = true;
        requestOrNull.done(function () {
          $dialog.dialog('close');
        }).always(function () {
          busy = false;
        });
      };

      var buttons = [{text: 'Save', click: function () {
        var payload;
        try {
          payload = readEditor($form, ctx);
        } catch (message) {
          $form.find('.ee-error').text(message);
          return;
        }
        finish(onSave(payload));
      }}];
      if (onDelete) {
        buttons.push({text: 'Delete', click: function () {
          if (confirm(occurrenceOnly ? 'Delete this occurrence?' : 'Are you sure you want to delete this?')) {
            finish(onDelete());
          }
        }});
      }
      buttons.push({text: 'Cancel', click: function () { $dialog.dialog('close'); }});

      $dialog.dialog({
        modal: true,
        title: title,
        width: 560,
        resizable: false,
        buttons: buttons,
        close: function () {
          $form.find('.ee-date').datepicker('destroy');
          $dialog.dialog('destroy').remove();
        }
      });
    });
  }

  // ---- Clicking, adding, dragging ---------------------------------------------------------------

  function addEntry(ctx, data) {
    openEditor(ctx, ctx.kind === 'room' ? 'New booking' : 'New shift', data, false, function (payload) {
      return saveEntry(ctx, null, null, payload).done(ctx.refresh);
    });
  }

  function editEntry(ctx, entry) {
    if (!ctx.editable) {
      return;
    }
    var open = function (scope) {
      if (scope === null) {
        return;
      }
      //Editing the series shows the series' own first date and times.
      var data = scope === 'series' ? _.extend({}, entry, {Start: entry.SeriesStart, End: entry.SeriesEnd}) : entry;
      var title = scope === 'occurrence' ? 'Edit this occurrence' : (scope === 'series' ? 'Edit the series' : 'Edit');
      openEditor(ctx, title, data, scope === 'occurrence', function (payload) {
        return saveEntry(ctx, entry, scope, payload).done(ctx.refresh);
      }, function () {
        return deleteEntry(ctx, entry, scope).done(ctx.refresh);
      });
    };
    if (entry.occurrence) {
      askScope('Do you want to edit only this occurrence, or the whole series?', open);
    } else {
      open(undefined);
    }
  }

  //The fields of an entry to send back when only its time (or room) changes.
  function payloadFor(ctx, entry) {
    var keys = ctx.kind === 'room' ? ['Title', 'RoomId', 'Attendee', 'Host'] : ['Title', 'Employee', 'Availability'];
    return _.extend(_.pick(entry, keys), {RecurrenceRule: entry.RecurrenceRule});
  }

  //An event was dragged or resized. changes has the new Start and End (and RoomId for rooms).
  function moveEntry(ctx, info, changes) {
    var entry = info.event.extendedProps.entry;
    var go = function (scope) {
      if (scope === null) {
        info.revert();
        return;
      }
      var payload = _.extend(payloadFor(ctx, entry), changes);
      if (scope === 'series') {
        //Move the whole series by the same amount. Moving it to other days would not change which days
        //of the week it repeats on, so that is done in the editor instead.
        if (changes.Start.slice(0, 10) !== entry.Start.slice(0, 10)) {
          alert('To move a repeating event to other days, click it and edit the series.');
          info.revert();
          return;
        }
        var moved = minutesBetween(entry.Start, changes.Start);
        var stretched = minutesBetween(entry.End, changes.End);
        payload.Start = addMinutes(entry.SeriesStart, moved);
        payload.End = addMinutes(entry.SeriesEnd, stretched);
      }
      payload.Start = payload.Start.replace(' ', 'T');
      payload.End = payload.End.replace(' ', 'T');
      saveEntry(ctx, entry, scope, payload).done(ctx.refresh).fail(info.revert);
    };
    if (entry.occurrence) {
      askScope('Do you want to move only this occurrence, or the whole series?', go);
    } else {
      go(undefined);
    }
  }

  // ---- Room calendars ---------------------------------------------------------------------------

  //One day, with a column per room, like Kendo's day view grouped by room. FullCalendar's free
  //version has no resource columns, so each "day" column of a multi-day view stands for a room:
  //column i is the date 2000-01-03 + i days, and the real date is kept in ctx.date.
  var COLUMN_BASE = Date.UTC(2000, 0, 3);

  function columnDate(index) {
    return new Date(COLUMN_BASE + index * 86400000).toISOString().slice(0, 10);
  }

  function columnOf(date) {
    return Math.floor((date.getTime() - COLUMN_BASE) / 86400000);
  }

  //options: el, url (e.g. '/roomschedule/api/classroom'), editable
  function roomCalendar(options) {
    var ctx = {kind: 'room', url: options.url, editable: options.editable, date: today(), dayStart: '08:00', dayEnd: '22:00'};
    var $el = $(options.el).empty();
    var $toolbar = $('<div class="room-toolbar">' +
      '<button type="button" class="room-prev" title="Previous day">&#9664;</button>' +
      '<button type="button" class="room-today">Today</button>' +
      '<button type="button" class="room-next" title="Next day">&#9654;</button>' +
      '<input type="text" class="room-date-picker" size="10" title="Go to a date" />' +
      '<span class="room-date"></span>' +
      '<span class="room-legend"><span style="background:' + ROOM_TYPES[1].color + '"></span>Class' +
      '<span style="background:' + ROOM_TYPES[2].color + '"></span>Event</span></div>').appendTo($el);
    var calendarEl = $('<div class="room-calendar"></div>').appendTo($el)[0];

    var showDate = function (date) {
      ctx.date = date;
      $toolbar.find('.room-date').text(new Date(wallMs(date + ' 12:00:00')).toLocaleDateString('en-US',
        {timeZone: 'UTC', weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'}));
      $toolbar.find('.room-date-picker').val(date);
      if (ctx.calendar) {
        ctx.calendar.refetchEvents();
      }
    };
    $toolbar.find('.room-prev').on('click', function () { showDate(addDays(ctx.date, -1)); });
    $toolbar.find('.room-next').on('click', function () { showDate(addDays(ctx.date, 1)); });
    $toolbar.find('.room-today').on('click', function () { showDate(today()); });
    $toolbar.find('.room-date-picker').datepicker({dateFormat: 'yy-mm-dd', onSelect: function (date) { showDate(date); }});
    showDate(ctx.date);

    ctx.refresh = function () { ctx.calendar.refetchEvents(); };

    $.getJSON(options.url + '/rooms', function (rooms) {
      ctx.rooms = rooms;
      var roomIndex = {};
      _.each(rooms, function (room, index) { roomIndex[room.id] = index; });

      //The wall-clock time of a column position, on the real date being shown.
      var realTime = function (isoString) {
        return ctx.date + ' ' + isoString.slice(11, 19);
      };

      ctx.calendar = new FullCalendar.Calendar(calendarEl, {
        timeZone: 'UTC',
        initialDate: columnDate(0),
        initialView: 'rooms',
        views: {rooms: {type: 'timeGrid', duration: {days: rooms.length}}},
        headerToolbar: false,
        allDaySlot: false,
        slotMinTime: ctx.dayStart,
        slotMaxTime: ctx.dayEnd,
        height: 970,
        expandRows: true,
        editable: ctx.editable,
        selectable: ctx.editable,
        selectMirror: true,
        dayHeaderContent: function (arg) {
          var room = rooms[columnOf(arg.date)];
          return room ? room.name : '';
        },
        //The header's hidden label for screen readers says the column's date; make it the room too.
        dayHeaderDidMount: function (arg) {
          var room = rooms[columnOf(arg.date)], label = arg.el.firstElementChild;
          if (room && label && !label.hasAttribute('aria-hidden')) {
            label.textContent = room.name;
          }
        },
        //A booking stays in one room column.
        selectAllow: function (span) {
          return columnOf(span.start) === columnOf(new Date(span.end.getTime() - 1));
        },
        eventAllow: function (span) {
          return columnOf(span.start) === columnOf(new Date(span.end.getTime() - 1));
        },
        events: function (info, success, failure) {
          $.getJSON(options.url, {start: ctx.date, end: addDays(ctx.date, 1)}).done(function (entries) {
            success(_.compact(_.map(entries, function (entry) {
              var column = roomIndex[entry.RoomId];
              if (column === undefined) {
                return null;
              }
              var day = columnDate(column);
              //Bookings from before the same-day rule are cut off at midnight.
              var end = entry.End.slice(0, 10) === entry.Start.slice(0, 10) ? entry.End.slice(11) : '23:59:59';
              var type = ROOM_TYPES[entry.Attendee] || ROOM_TYPES[1];
              return {
                id: entry.id + (entry.occurrence ? '@' + entry.occurrence : ''),
                title: entry.Title,
                start: day + 'T' + entry.Start.slice(11),
                end: day + 'T' + end,
                color: type.color,
                contrastColor: '#331900',
                extendedProps: {entry: entry}
              };
            })));
          }).fail(function () { failure(new Error('Could not load the schedule.')); });
        },
        eventContent: function (arg) {
          var entry = arg.event.extendedProps.entry;
          if (!entry) {
            return true;
          }
          return {html: '<div class="room-event">' + _.escape(entry.Title) +
            (entry.Host ? '<br /><span class="room-event-host">' + _.escape(entry.Host) + '</span>' : '') +
            (entry.occurrence ? ' <span class="room-event-repeats" title="Repeats">&#8635;</span>' : '') + '</div>'};
        },
        eventDidMount: function (arg) {
          var entry = arg.event.extendedProps.entry;
          if (entry) {
            arg.el.title = entry.Title + '\n' + shortTime(entry.Start) + ' - ' + shortTime(entry.End) + (entry.Host ? '\n' + entry.Host : '');
          }
        },
        select: function (info) {
          ctx.calendar.unselect();
          addEntry(ctx, {Title: '', RoomId: rooms[columnOf(info.start)].id, Attendee: 1, Host: '',
            Start: realTime(info.startStr), End: realTime(info.endStr), RecurrenceRule: ''});
        },
        eventClick: function (info) {
          editEntry(ctx, info.event.extendedProps.entry);
        },
        eventDrop: function (info) {
          moveEntry(ctx, info, {Start: realTime(info.event.startStr), End: realTime(info.event.endStr),
            RoomId: rooms[columnOf(info.event.start)].id});
        },
        eventResize: function (info) {
          moveEntry(ctx, info, {Start: realTime(info.event.startStr), End: realTime(info.event.endStr)});
        }
      });
      ctx.calendar.render();
    });

    return ctx;
  }

  // ---- Staff calendars --------------------------------------------------------------------------

  //A day or week of shifts, colored by employee. A day runs from 07:00 to 02:00, so a shift that ends
  //after midnight shows as one block on the day it starts.
  //options: el, url, people (with id, fullname, schedule_color), editable, defaultUntil (date or null),
  //isShown(employeeId), onHours({employeeId: 'HH:MM'}) with each person's hours in the days shown.
  function staffCalendar(options) {
    var ctx = {kind: 'staff', url: options.url, editable: options.editable, people: options.people,
      defaultUntil: options.defaultUntil};
    var people = _.indexBy(options.people, 'id');

    ctx.refresh = function () { ctx.calendar.refetchEvents(); };

    var hoursText = function (ms) {
      var minutes = Math.round(ms / 60000);
      var hours = Math.floor(minutes / 60);
      return (hours < 10 ? '0' : '') + hours + ':' + ('0' + (minutes % 60)).slice(-2);
    };

    ctx.calendar = new FullCalendar.Calendar(options.el, {
      timeZone: ZONE,
      initialView: 'timeGridWeek',
      headerToolbar: {left: 'prev,next today', center: 'title', right: 'timeGridDay,timeGridWeek'},
      allDaySlot: false,
      slotMinTime: '07:00',
      slotMaxTime: '26:00',
      //Half-hour rows (times snap to 15 minutes), and the whole day shown without scrolling.
      slotDuration: '00:30:00',
      snapDuration: '00:15:00',
      height: 'auto',
      nowIndicator: true,
      editable: ctx.editable,
      selectable: ctx.editable,
      selectMirror: true,
      events: function (info, success, failure) {
        $.getJSON(options.url, {start: info.startStr, end: info.endStr}).done(function (entries) {
          success(_.map(entries, function (entry) {
            var person = people[entry.Employee] || {fullname: 'Unknown', schedule_color: '#888888'};
            var unavailable = Number(entry.Availability) === 1;
            return {
              id: entry.id + (entry.occurrence ? '@' + entry.occurrence : ''),
              title: person.fullname,
              start: entry.Start.replace(' ', 'T'),
              end: entry.End.replace(' ', 'T'),
              color: unavailable ? UNAVAILABLE_COLOR : person.schedule_color,
              display: options.isShown(entry.Employee) ? 'auto' : 'none',
              extendedProps: {entry: entry}
            };
          }));
        }).fail(function () { failure(new Error('Could not load the schedule.')); });
      },
      //Like the old template: start time, name, end time.
      eventContent: function (arg) {
        var entry = arg.event.extendedProps.entry;
        if (!entry) {
          return true;
        }
        var name = arg.event.title + (Number(entry.Availability) === 1 ? ' (unavailable)' : '');
        return {html: '<div class="employee-template">' + shortTime(entry.Start) + '<br />' + _.escape(name) +
          '<br />' + shortTime(entry.End) + '</div>'};
      },
      //Total each person's scheduled hours (not counting unavailable time) for the days shown.
      eventsSet: function (events) {
        var view = ctx.calendar.view, totals = {};
        _.each(events, function (event) {
          var entry = event.extendedProps.entry;
          if (!entry || Number(entry.Availability) === 1 || event.start < view.activeStart || event.start >= view.activeEnd) {
            return;
          }
          totals[entry.Employee] = (totals[entry.Employee] || 0) + (event.end - event.start);
        });
        var hours = {};
        _.each(totals, function (ms, id) { hours[id] = hoursText(ms); });
        options.onHours(hours);
      },
      select: function (info) {
        ctx.calendar.unselect();
        var first = _.find(options.people, function (person) { return options.isShown(person.id); }) || options.people[0];
        if (!first) {
          alert('There is nobody on this schedule yet.');
          return;
        }
        addEntry(ctx, {Title: '', Employee: first.id, Availability: 0, Start: wall(info.startStr), End: wall(info.endStr), RecurrenceRule: ''});
      },
      eventClick: function (info) {
        editEntry(ctx, info.event.extendedProps.entry);
      },
      eventDrop: function (info) {
        moveEntry(ctx, info, {Start: wall(info.event.startStr), End: wall(info.event.endStr)});
      },
      eventResize: function (info) {
        moveEntry(ctx, info, {Start: wall(info.event.startStr), End: wall(info.event.endStr)});
      }
    });
    ctx.calendar.render();

    return ctx;
  }

  return {
    roomCalendar: roomCalendar,
    staffCalendar: staffCalendar,
    //For tests in the browser console
    _parseRule: parseRule,
    _addMinutes: addMinutes
  };
})(jQuery, _);
