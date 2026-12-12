UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.UserDetailsModalView = Marionette.View.extend({

    tagName : "div",

    initialize : function() {
      this.template = Handlebars.compile(tpl.get('userDetailsModal'));
    },

    //Extra values for the template: the list of positions for the dropdown (with the
    //user's own position selected), and whether this is a new user.
    templateContext : function() {
      var positionId = Number(this.model.get('position_id'));
      return {
        isNew : this.model.isNew(),
        positions : UserListTab.positions.map(function(position) {
          return {
            id : position.id,
            name : position.get('position_name'),
            selected : position.id === positionId
          };
        })
      };
    },

    events : {
      'click .save' : 'saveItem',
      'click .delete' : 'deleteItem',
      'click .cancel' : 'cancelAction'
    },

    saveItem : function() {
      //The username, name and email used to come from LDAP. Now they are typed in.
      var fields = {
        username: $.trim($('#username').val()),
        fullname: $.trim($('#fullname').val()),
        position_id: parseInt($('#position-id').val(), 10),
        email: $.trim($('#email').val()),
        schedule_color: $('#schedule_color').val(),
        //Store just the digits, the list formats them
        phone: $('#phone').val().replace(/\D/g, ''),
        acc_room: $('#acc_room').is(':checked'),
        acc_avlog: $('#acc_avlog').is(':checked'),
        acc_inv: $('#acc_inv').is(':checked'),
        acc_emp: $('#acc_emp').is(':checked'),
        acc_useradm: $('#acc_useradm').is(':checked'),
        acc_crud_timesheet: $('#acc_crud_timesheet').is(':checked'),
        acc_view_timesheet: $('#acc_view_timesheet').is(':checked'),
        acc_gen_timesheet: $('#acc_gen_timesheet').is(':checked'),
        acc_crud_schedule: $('#acc_crud_schedule').is(':checked')
      };
      //Only send a password if one was typed. For an existing user a blank password keeps the old one.
      if ($('#password').val() !== '') {
        fields.password = $('#password').val();
      }

      this.model.saveUser(fields, function() {
        UserListTab.UserListTabController.closeModal();
      });
    },

    deleteItem : function() {
      if (confirm('Are you sure you want to delete ' + this.model.get('fullname') + '?')) {
        this.model.destroy({
          wait : true,
          success : function() {
            UserListTab.UserListTabController.closeModal();
          },
          error : function(m, xhr) {
            alert(UserListTab.errorMessage(xhr));
          }
        });
      }
    },

    cancelAction : function() {
      UserListTab.UserListTabController.closeModal();
    }
  });
});
