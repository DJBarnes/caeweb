//Define a Special Room Tab module for the scheduler to live in.
RoomScheduleApp.module('RoomScheduleSpecialRoomTab', function (RoomScheduleSpecialRoomTab, App, Backbone, Marionette, $, _) {

  //Define a special room controller for all the functions related to special rooms
  RoomScheduleSpecialRoomTab.SpecialRoomController = {

    //Function to display the scheduler for the special rooms. It shows one day with a column for each room,
    //like the original Kendo scheduler grouped by room. The calendar itself is in js/scheduler.js; it
    //reads the rooms from api/specialroom/rooms and the bookings from api/specialroom.
    showRoomSchedule : function() {
      RoomScheduleSpecialRoomTab.schedule = CAEScheduler.roomCalendar({
        el: $("#tabsContent")[0],
        url: '/roomschedule/api/specialroom',
        //Everyone who can see the room schedule can book rooms, as before.
        editable: true
      });
    }
  };
});
