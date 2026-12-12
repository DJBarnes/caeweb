//Define the module for the ProgrammerScheduleTab logic to live in.
EmployeeApp.module('ProgrammerScheduleTab', function (ProgrammerScheduleTab, App, Backbone, Marionette, $, _) {
  
  //Define a employeeFilter array that will be used to filter the scheduler
  ProgrammerScheduleTab.employeeFilter = [];

  //Define a controller to hold all of the functions for this module.
  ProgrammerScheduleTab.ProgrammerScheduleController = {

    //function to get the programmer schedule info
    getProgrammerScheduleInfo : function(callback, editable) {
      //The following view is namespaced to adminScheduleTab even though it is used for attendets too.
      //Assign the passed in editable parameter to a property of the controller that can be accessed by
      //the showProgrammerSchedule function to show the schedule as editable or not.
      EmployeeApp.AdminScheduleTab.AdminScheduleController.scheduleIsEditable = editable;

      //Create a new schedule view and show it.
      ProgrammerScheduleTab.scheduleView = new App.AdminScheduleTab.ScheduleView();
      EmployeeApp.tabDiv.showChildView('tabContent', ProgrammerScheduleTab.scheduleView);

      //If the programmer list does not exist
      if (typeof(ProgrammerScheduleTab.programmerList === 'undefined')) {
        //create a new programmer list
        ProgrammerScheduleTab.programmerList = new ProgrammerScheduleTab.ProgrammerCollection();
        //fetch the programmers list from the server, on success call the callback function
        ProgrammerScheduleTab.programmerList.fetch({success:callback});
      } else { //already have the programmer list, simply call the callback
        callback();
      }
    },

    //function to show the employee names, and setup the filter to work.
    showProgrammerScheduleInfo : function() {
      //reset the employee filter to an empty array.
      ProgrammerScheduleTab.employeeFilter = [];

      //for each programmer in the programmer list, add thier id to the employee filter
      ProgrammerScheduleTab.programmerList.each(function(model) {
        ProgrammerScheduleTab.employeeFilter.push(model.get('id'));
      });
    
      //create a new employee select section view. This is the view that allows the users to be removed and added from the schedule view.
      ProgrammerScheduleTab.employeeSelectSection = new App.ProgrammerScheduleTab.EmployeeSelectSectionCollectionView({collection:ProgrammerScheduleTab.programmerList});
      //show the employee select section view
      ProgrammerScheduleTab.scheduleView.showChildView('employeeSelectSection', ProgrammerScheduleTab.employeeSelectSection);

      //run an ajax request to get the end of the next semester. This will be used to set the default new shift
      //end date for any new shifts that are scheduled. On success call the showProgrammerSchedule function and pass it the data.
      $.ajax({
        url:'/employee/api/endofnextsemester',
        success:ProgrammerScheduleTab.ProgrammerScheduleController._showProgrammerSchedule
      });
    },

    //function to actually show the scheduler. The calendar itself is in js/scheduler.js (FullCalendar, in
    //place of the Kendo scheduler).
    _showProgrammerSchedule : function(data) {
      //The end of the next semester is the default end date for new repeating shifts. It is null when
      //no next semester has been set up.
      var semesterEnd = (typeof data === 'string' && data !== '' ? JSON.parse(data) : data);

      ProgrammerScheduleTab.schedule = CAEScheduler.staffCalendar({
        el: $("#scheduleSection")[0],
        url: '/employee/api/programmerschedule',
        people: ProgrammerScheduleTab.programmerList.toJSON(),
        //set the editable property to the permission level assigned by the get...ScheduleInfo function above.
        editable: EmployeeApp.AdminScheduleTab.AdminScheduleController.scheduleIsEditable,
        defaultUntil: semesterEnd || null,
        //Only show the employees that are toggled on in the employee select section
        isShown: function(employeeId) {
          return ProgrammerScheduleTab.employeeFilter.indexOf(employeeId) >= 0;
        },
        //whenever the shifts shown change, update each employee's hours.
        onHours: ProgrammerScheduleTab.ProgrammerScheduleController.showEmployeeHours
      });
    },

    //function to display the employee hours for the day or week depending on the view. hours has the
    //total for each employee id, as a time string like 12:30.
    showEmployeeHours : function(hours) {
      //Anyone without shifts in the days shown has 0 hours.
      ProgrammerScheduleTab.programmerList.each(function(model) {
        model.set({'hours' : hours[model.get('id')] || '00:00'});
      });
    }
  };
});