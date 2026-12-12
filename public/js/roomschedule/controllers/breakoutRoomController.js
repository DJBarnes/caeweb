//Define a Breakout Room Tab module for the scheduler to live in.
RoomScheduleApp.module('RoomScheduleBreakoutRoomTab', function (RoomScheduleBreakoutRoomTab, App, Backbone, Marionette, $, _) {

  //Define a breakout room controller for all the functions related to breakout rooms
  RoomScheduleBreakoutRoomTab.BreakoutRoomController = {

    //Function to display the scheduler for the breakout rooms. It shows one day with a column for each room,
    //like the original Kendo scheduler grouped by room. The calendar itself is in js/scheduler.js; it
    //reads the rooms from api/breakoutroom/rooms and the bookings from api/breakoutroom.
    showRoomSchedule : function() {
      RoomScheduleBreakoutRoomTab.schedule = CAEScheduler.roomCalendar({
        el: $("#tabsContent")[0],
        url: '/roomschedule/api/breakoutroom',
        //Everyone who can see the room schedule can book rooms, as before.
        editable: true
      });
    }
  };
});
