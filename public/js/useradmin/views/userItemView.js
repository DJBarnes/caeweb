UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.UserItemView = Marionette.View.extend({

    tagName: 'tr',

    initialize : function(options) {
      this.options = options || {};
      this.template = Handlebars.compile(tpl.get('_usersRow'));
      this.model.attributes.phone = this.formatPhone(this.model.attributes.phone);
      this.model.bind('change', this.render, this);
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


    // Function to format
    formatPhone: function(phoneNumber){
      phoneNumber = "(" + phoneNumber.substring(0,3) + ") "
                          + phoneNumber.substring(3,6) + "-"
                          + phoneNumber.substring(6,10);
      return phoneNumber;
    },

    showDetails : function(e) {

      // To change
      // if (e.target.nodeName !== "BUTTON") {
      //   InventoryTab.InventoryController.showInventoryItemModal(this.model);
      // }
    }

  });
});