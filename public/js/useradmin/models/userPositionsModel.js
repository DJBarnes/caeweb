UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.PositionModel = Backbone.Model.extend({
    defaults : {
      'position_name':'',
      'created_at':'',
      'updated_at':''
    }
  });

  UserListTab.PositionCollection = Backbone.Collection.extend({
    model : UserListTab.PositionModel,
    url : 'api/userstype',

    //Look up a position's name by its id. Used for the Type column and the modal dropdown.
    nameFor : function(id) {
      var position = this.get(id);
      return position ? position.get('position_name') : id;
    }
  });
});
