UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.UserListTabController = {

    getUserList : function(callback) {
      if (typeof UserListTab.userList === "undefined") {
        console.log('Getting Users Data');
        UserListTab.userList = new UserAdminApp.UserListTab.UserCollection();
        UserListTab.positions = new UserAdminApp.UserListTab.PositionCollection();
        //The positions are needed to show the Type column, so fetch them first
        UserListTab.positions.fetch({success : function() {
          UserListTab.userList.fetch({success : callback});
        }});
      } else {
        callback();
      }
    },

    showUserTable : function() {
      var tabContentDiv = new UserListTab.UserCompositeView({collection: UserListTab.userList,'contentName':'usersTable'});
      App.tabDiv.showChildView('tabContent', tabContentDiv);
    },

    //Show the modal box to edit an existing user
    showUserModal : function(theModel) {
      $('#fade').addClass('fade');
      $('#modalBox').addClass('modalBox');
      var modalView = new UserListTab.UserDetailsModalView({model:theModel});
      App.tabDiv.showChildView('modalArea', modalView);
    },

    //Show the modal box to add a new user. Same form, but with a new model and no delete button
    showUserAddModal : function() {
      $('#addNew').prop('disabled',true);
      $('#fade').addClass('fade');
      $('#modalBox').addClass('modalBox');
      $('#addNew').prop('disabled',false);
      var modalView = new UserListTab.UserAddModalView({model:new UserListTab.UserModel()});
      App.tabDiv.showChildView('modalArea', modalView);
      $('#delete').hide();
    },

    //Remove the fade overlay and modal box, and close the modal view
    closeModal : function() {
      $('#fade').removeClass('fade');
      $('#modalBox').removeClass('modalBox');
      App.tabDiv.getRegion('modalArea').empty();
    }

  };
});
