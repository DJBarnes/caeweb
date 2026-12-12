UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.UserModel = Backbone.Model.extend({
    defaults : {
      'id' : null,
      'username':'',
      'fullname':'',
      'position_id':1,
      'email':'',
      'schedule_color':'#3366cc',
      'phone':'',
      'acc_room':false,
      'acc_avlog':false,
      'acc_inv':false,
      'acc_emp':false,
      'acc_useradm':false,
      'acc_crud_timesheet':false,
      'acc_view_timesheet':false,
      'acc_gen_timesheet':false,
      'acc_crud_schedule':false,
      'created_at':'',
      'updated_at':''
    },

    urlRoot : 'api/users',

    //Save the user (new or existing) to the server side. The modal is only closed in the
    //success callback, so a validation error from the server leaves the form open.
    saveUser : function(fields, onSuccess) {
      var isNew = this.isNew();
      var options = {
        wait : true,
        success : function() {
          onSuccess();
        },
        error : function(model, xhr) {
          alert(UserListTab.errorMessage(xhr));
        }
      };
      if (isNew) {
        this.set(fields);
        UserAdminApp.UserListTab.userList.create(this, options);
      } else {
        this.save(fields, options);
      }
    }
  });

  UserListTab.UserCollection = Backbone.Collection.extend({
    model : UserListTab.UserModel,
    url : 'api/users',

    comparator: function(item) {
     return (Number(item.get('id')));
    }

  });

  //Turn a failed ajax response from the server into a message for the user
  UserListTab.errorMessage = function(xhr) {
    var json = xhr.responseJSON || {};
    if (json.errors) {
      return _.flatten(_.values(json.errors)).join('\n');
    }
    return json.message || 'Error saving the user.';
  };
});
