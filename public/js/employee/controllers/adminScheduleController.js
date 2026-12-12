//Define the module for the AdminScheduleTab logic to live in
EmployeeApp.module('AdminScheduleTab', function (AdminScheduleTab, App, Backbone, Marionette, $, _) {
  
  //Define a employeeFilter array that will be used to filter the scheduler
  AdminScheduleTab.employeeFilter = [];

  //Define a controller to hold all of the functions for this module.
  AdminScheduleTab.AdminScheduleController = {

    //function to get the programmer schedule info
    getAdminScheduleInfo : function(callback, editable) {
      //Assign the passed in editable parameter to a property of the controller that can be accessed by
      //the showAdminSchedule function to show the schedule as editable or not.
      AdminScheduleTab.AdminScheduleController.scheduleIsEditable = editable;

      //Create a new schedule view and show it
      AdminScheduleTab.scheduleView = new AdminScheduleTab.ScheduleView();
      EmployeeApp.tabDiv.showChildView('tabContent', AdminScheduleTab.scheduleView);

      //If the admin list does not exist
      if (typeof(AdminScheduleTab.adminList === 'undefined')) {
        //create new admin list
        AdminScheduleTab.adminList = new AdminScheduleTab.AdminCollection();
        //fetch the admin list from the server, on success call the callback funciton
        AdminScheduleTab.adminList.fetch({success:callback});
      } else { //already have the admin list, simply call the callback
        callback();
      }
    },

    //function to show the employee names, and setup the filter to work.
    showAdminScheduleInfo : function() {
      //reset the employee filter to an empty array.
      AdminScheduleTab.employeeFilter = [];

      //for each admin in the admin list, add thier id to the employee filter
      AdminScheduleTab.adminList.each(function(model) {
        AdminScheduleTab.employeeFilter.push(model.get('id'));
      });

      //create a new employee select section view. This is the view that allows the users to be removed and added from the schedule view.
      AdminScheduleTab.employeeSelectSection = new AdminScheduleTab.EmployeeSelectSectionCollectionView({collection:AdminScheduleTab.adminList});
      //show the employee select section view
      AdminScheduleTab.scheduleView.showChildView('employeeSelectSection', AdminScheduleTab.employeeSelectSection);

      //run an ajax request to get the end of the next semester. This will be used to set the default new shift
      //end date for any new shifts that are scheduled. On success call the showAdminSchedule function and pass it the data
      $.ajax({
        url:'/employee/api/endofnextsemester',
        success:AdminScheduleTab.AdminScheduleController._showAdminSchedule
      });
    },

    //function to actually show the scheduler. The calendar itself is in js/scheduler.js (FullCalendar, in
    //place of the Kendo scheduler).
    _showAdminSchedule : function(data) {
      //The end of the next semester is the default end date for new repeating shifts. It is null when
      //no next semester has been set up.
      var semesterEnd = (typeof data === 'string' && data !== '' ? JSON.parse(data) : data);

      AdminScheduleTab.schedule = CAEScheduler.staffCalendar({
        el: $("#scheduleSection")[0],
        url: '/employee/api/adminschedule',
        people: AdminScheduleTab.adminList.toJSON(),
        //set the editable property to the permission level assigned by the get...ScheduleInfo function above.
        editable: EmployeeApp.AdminScheduleTab.AdminScheduleController.scheduleIsEditable,
        defaultUntil: semesterEnd || null,
        //Only show the employees that are toggled on in the employee select section
        isShown: function(employeeId) {
          return AdminScheduleTab.employeeFilter.indexOf(employeeId) >= 0;
        },
        //whenever the shifts shown change, update each employee's hours.
        onHours: AdminScheduleTab.AdminScheduleController.showEmployeeHours
      });
    },

    //function to display the employee hours for the day or week depending on the view. hours has the
    //total for each employee id, as a time string like 12:30.
    showEmployeeHours : function(hours) {
      //Anyone without shifts in the days shown has 0 hours.
      AdminScheduleTab.adminList.each(function(model) {
        model.set({'hours' : hours[model.get('id')] || '00:00'});
      });
    }
  };
});