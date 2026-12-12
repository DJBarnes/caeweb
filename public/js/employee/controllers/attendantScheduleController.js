//Define the module for the AttendantScheduleTab logic to live in.
EmployeeApp.module('AttendantScheduleTab', function (AttendantScheduleTab, App, Backbone, Marionette, $, _) {
  
  //Define a employeeFilter array that will be used to filter the scheduler
  AttendantScheduleTab.employeeFilter = [];

  //Define a controller to hold all of the functions for this module.
  AttendantScheduleTab.AttendantScheduleController = {

    //function to get the Attendent schedule info.
    getAttendantScheduleInfo : function(callback, editable) {
      //The following view is namespaced to adminScheduleTab even though it is used for attendets too.
      //Assign the passed in editable parameter to a property of the controller that can be accessed by
      //the showAdminSchedule function to show the schedule as editable or not.
      EmployeeApp.AdminScheduleTab.AdminScheduleController.scheduleIsEditable = editable;

      //Create a new schedule view and show it
      AttendantScheduleTab.scheduleView = new App.AdminScheduleTab.ScheduleView();
      EmployeeApp.tabDiv.showChildView('tabContent', AttendantScheduleTab.scheduleView);

      //If the admin list does not exist
      if (typeof(AttendantScheduleTab.attendantList === 'undefined')) {
        //create new attendant list
        AttendantScheduleTab.attendantList = new AttendantScheduleTab.AttendantCollection();
        //fetch the attendant list from the server, on success call the callback function
        AttendantScheduleTab.attendantList.fetch({success:callback});
      } else { //already have the attendant list, simply call the callback
        callback();
      }
    },

    //function to show the employee names, and setup the filter to work.
    showAttendantScheduleInfo : function() {
      //reset the employee filter to an empty array.
      AttendantScheduleTab.employeeFilter = [];

      //for each programmer in the programmer list, add thier id to the employee filter
      AttendantScheduleTab.attendantList.each(function(model) {
        AttendantScheduleTab.employeeFilter.push(model.get('id'));
      });
    
      //create a new employee select section view. This is the view that allows the users to be removed and added from the schedule view.
      AttendantScheduleTab.employeeSelectSection = new App.AttendantScheduleTab.EmployeeSelectSectionCollectionView({collection:AttendantScheduleTab.attendantList});
      //show the employee select section view
      AttendantScheduleTab.scheduleView.showChildView('employeeSelectSection', AttendantScheduleTab.employeeSelectSection);

      //run an ajax request to get the end of the next semester. This will be used to set the default new shift
      //end date for any new shifts that are scheduled. On success call the showAttendantSchedule function and pass it the data.
      $.ajax({
        url:'/employee/api/endofnextsemester',
        success:AttendantScheduleTab.AttendantScheduleController.showAttendantSchedule
      });
    },

    //function to actually show the scheduler. The calendar itself is in js/scheduler.js (FullCalendar, in
    //place of the Kendo scheduler).
    showAttendantSchedule : function(data) {
      //The end of the next semester is the default end date for new repeating shifts. It is null when
      //no next semester has been set up.
      var semesterEnd = (typeof data === 'string' && data !== '' ? JSON.parse(data) : data);

      AttendantScheduleTab.schedule = CAEScheduler.staffCalendar({
        el: $("#scheduleSection")[0],
        url: '/employee/api/attendantschedule',
        people: AttendantScheduleTab.attendantList.toJSON(),
        //set the editable property to the permission level assigned by the get...ScheduleInfo function above.
        editable: EmployeeApp.AdminScheduleTab.AdminScheduleController.scheduleIsEditable,
        defaultUntil: semesterEnd || null,
        //Only show the employees that are toggled on in the employee select section
        isShown: function(employeeId) {
          return AttendantScheduleTab.employeeFilter.indexOf(employeeId) >= 0;
        },
        //whenever the shifts shown change, update each employee's hours.
        onHours: AttendantScheduleTab.AttendantScheduleController.showEmployeeHours
      });
    },

    //function to display the employee hours for the day or week depending on the view. hours has the
    //total for each employee id, as a time string like 12:30.
    showEmployeeHours : function(hours) {
      //Anyone without shifts in the days shown has 0 hours.
      AttendantScheduleTab.attendantList.each(function(model) {
        model.set({'hours' : hours[model.get('id')] || '00:00'});
      });
    }
  };
});