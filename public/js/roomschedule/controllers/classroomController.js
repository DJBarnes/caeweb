//Define a Classroom Tab module for the scheduler to live in.
RoomScheduleApp.module('RoomScheduleClassroomTab', function (RoomScheduleClassroomTab, App, Backbone, Marionette, $, _) {

  //Define a classroom controller for all the functions related to classrooms
  RoomScheduleClassroomTab.ClassroomController = {

    //Function to display the scheduler for the classrooms. It shows one day with a column for each room,
    //like the original Kendo scheduler grouped by room. The calendar itself is in js/scheduler.js; it
    //reads the rooms from api/classroom/rooms and the bookings from api/classroom.
    showRoomSchedule : function() {
      RoomScheduleClassroomTab.schedule = CAEScheduler.roomCalendar({
        el: $("#tabsContent")[0],
        url: '/roomschedule/api/classroom',
        //Everyone who can see the room schedule can book rooms, as before.
        editable: true
      });
    }
  };
});
