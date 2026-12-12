UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.UserItemView = Marionette.View.extend({

    tagName: 'tr',

    initialize : function(options) {
      this.options = options || {};
      this.template = Handlebars.compile(tpl.get('_usersRow'));
      this.listenTo(this.model, 'change', this.render);
    },

    attributes : function(){
      var classValue = UserListTab.userList.indexOf(this.model);
      var classProperty = '';
      if ((Number(classValue)%2) === 0) {
        classProperty = 'even';
      } else {
        classProperty = 'odd';
      }
      return {
        id : this.model.get('id'),
        class : classProperty + ' itemRow'
      };
    },

    events : {
      'dblclick' : 'showDetails'
    },

    //Format the phone number and look up the position name for display only. The model keeps
    //the plain digits and position id, so saving the user sends them back unchanged.
    templateContext : function() {
      return {
        phoneFormatted : this.formatPhone(this.model.get('phone') || ''),
        positionName : UserListTab.positions.nameFor(this.model.get('position_id'))
      };
    },

    // Function to format
    formatPhone: function(phoneNumber){
      if (phoneNumber.length !== 10) {
        return phoneNumber;
      }
      phoneNumber = "(" + phoneNumber.substring(0,3) + ") "
                          + phoneNumber.substring(3,6) + "-"
                          + phoneNumber.substring(6,10);
      return phoneNumber;
    },

    showDetails : function(e) {
      if (e.target.nodeName !== "BUTTON") {
        UserListTab.UserListTabController.showUserModal(this.model);
      }
    }

  });
});
