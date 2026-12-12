//Define the module EmployeeTab for all functions that apply to all tabs. Tab specific ones will be namespaced to thier specific tab.
EmployeeApp.module('EmployeeTab', function (EmployeeTab, App, Backbone, Marionette, $, _) {

  //Define a controller to hold all of the functions for this module.
  EmployeeTab.EmployeeController = {

    //function to create the main layout, and display it in the tabArea.
    _showBaseView : function() {
      EmployeeApp.tabDiv = new EmployeeApp.EmployeeTab.EmployeeTabView({'tabName':'employeeTab'});
      EmployeeApp.tabArea.show(EmployeeApp.tabDiv);
    },

    //function to create a viewable tabs collection. Fetch the viewable tabs based on user permissions
    //and then display the tabs in the tabs section of the layout.
    _showViewableTabs : function(callback) {
      //If we don't already have the tab list
      if (typeof(EmployeeApp.tabsCollection) === 'undefined') {
        //Make a new tab list collection
        EmployeeApp.tabsCollection = new EmployeeApp.EmployeeTab.ViewableTabCollection();
        //fetch the data for the new tabs collection, then show the tabs and call the passed in callback.
        EmployeeApp.tabsCollection.fetch({success : function() {
          EmployeeTab.EmployeeController._showTabRow(callback);
        }});
      } else { //Already have the tabs collection. No need to fetch again.
        EmployeeTab.EmployeeController._showTabRow(callback);
      }
    },

    //function to show the tabs in the tabs section of the layout. The view is made new each time: the
    //old one was destroyed along with the old layout, and Marionette 4 can't show a destroyed view again.
    _showTabRow : function(callback) {
      EmployeeApp.tabRow = new EmployeeApp.EmployeeTab.TabsItemView({collection:EmployeeApp.tabsCollection});
      EmployeeApp.tabDiv.showChildView('tabsList', EmployeeApp.tabRow);
      callback();
    },

    //function to create a new user model, and fetch thier permissions
    _getUserPermissions : function(callback) {
      //if we don't have the user model yet.
      if (typeof(EmployeeApp.currentUser === 'undefined')) {
        //create a new user model
        EmployeeApp.currentUser = new EmployeeApp.EmployeeTab.UserPermissionModel();
        //fetch the user model from the server, and on success call the callback
        EmployeeApp.currentUser.fetch({success : callback});
      } else { //already have the the current user. Just call the callback.
        callback();
      }
    },

    _showMyHoursTab : function() {
      EmployeeApp.MyHoursTab.MyHoursController.getIndexShifts(EmployeeApp.MyHoursTab.MyHoursController.showPageContent);
    },

    //function to determine which version of the admin schedule to show based on user permission, and then show it.
    _showAdminSchedule : function() {
      //if user has crud capability on schedule, pass true as the second parameter to getAdminScheduleInfo, else pass false.
      if (EmployeeApp.currentUser.get('acc_crud_schedule') === true) {
        App.AdminScheduleTab.AdminScheduleController.getAdminScheduleInfo(App.AdminScheduleTab.AdminScheduleController.showAdminScheduleInfo, true);
      } else {
        App.AdminScheduleTab.AdminScheduleController.getAdminScheduleInfo(App.AdminScheduleTab.AdminScheduleController.showAdminScheduleInfo, false);
      }
    },

    //function to determine which version of the attendant schedule to show based on user permission, and then show it.
    _showAttendantSchedule : function() {
      //if user has crud capability on schedule, pass true as the second parameter to getAdminScheduleInfo, else pass false.
      if (EmployeeApp.currentUser.get('acc_crud_schedule') === true) {
        App.AttendantScheduleTab.AttendantScheduleController.getAttendantScheduleInfo(App.AttendantScheduleTab.AttendantScheduleController.showAttendantScheduleInfo, true);
      } else {
        App.AttendantScheduleTab.AttendantScheduleController.getAttendantScheduleInfo(App.AttendantScheduleTab.AttendantScheduleController.showAttendantScheduleInfo, false);
      }
    },

    //function to determine which version of the programmer schedule to show based on user permission, and then show it.
    _showProgrammerSchedule : function() {
      //if user has crud capability on schedule, pass true as the second parameter to getAdminScheduleInfo, else pass false.
      if (EmployeeApp.currentUser.get('acc_crud_schedule') === true) {
        App.ProgrammerScheduleTab.ProgrammerScheduleController.getProgrammerScheduleInfo(App.ProgrammerScheduleTab.ProgrammerScheduleController.showProgrammerScheduleInfo, true);
      } else {
        App.ProgrammerScheduleTab.ProgrammerScheduleController.getProgrammerScheduleInfo(App.ProgrammerScheduleTab.ProgrammerScheduleController.showProgrammerScheduleInfo, false);
      }
    }
    
  };
});