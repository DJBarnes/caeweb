//Define a Computer Classroom Tab module for the scheduler to live in.
RoomScheduleApp.module('RoomScheduleComputerClassroomTab', function (RoomScheduleComputerClassroomTab, App, Backbone, Marionette, $, _) {

  //Define a computer classroom controller for all the functions related to computer classrooms
  RoomScheduleComputerClassroomTab.ComputerClassroomController = {

    //Function to display the scheduler for the computer classrooms. It shows one day with a column for each room,
    //like the original Kendo scheduler grouped by room. The calendar itself is in js/scheduler.js; it
    //reads the rooms from api/computerclassroom/rooms and the bookings from api/computerclassroom.
    showRoomSchedule : function() {
      RoomScheduleComputerClassroomTab.schedule = CAEScheduler.roomCalendar({
        el: $("#tabsContent")[0],
        url: '/roomschedule/api/computerclassroom',
        //Everyone who can see the room schedule can book rooms, as before.
        editable: true
      });
    }
  };
});
