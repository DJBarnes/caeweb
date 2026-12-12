UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  //Adding a user uses the same form as editing one. The model is new, so saving it
  //creates the user, and the controller hides the delete button.
  UserListTab.UserAddModalView = UserListTab.UserDetailsModalView.extend({});
});
