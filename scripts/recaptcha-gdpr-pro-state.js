window.onload = function(){
    document.querySelector('[data-slug="gdpr-compliant-recaptcha-for-all-forms"] .deactivate a').addEventListener('click', function(event){
        event.preventDefault();
        var urlRedirect = document.querySelector('[data-slug="gdpr-compliant-recaptcha-for-all-forms"] a').getAttribute('href');
    
        // create form container
        var formContainer = document.createElement('div');
        formContainer.style.backgroundColor = 'yellow';
        formContainer.setAttribute('id', 'deactivation-form-container');
        formContainer.innerHTML = `
          <h2>Reason for deactivation:</h2>
          <form id="deactivation-form">
            <input type="radio" name="grp_reason_short" value="Deactivation for testing" id="reason1" />
            <label for="reason1">Deactivation for testing</label><br>
            <input type="radio" name="grp_reason_short" value="Plugin doesn't work" id="reason2" />
            <label for="reason2">Plugin doesn't work, even when the browser-instance is logged off from Wordpress-administration.</label><br>
            <input type="radio" name="grp_reason_short" value="Found a better plugin" id="reason3" />
            <label for="reason3">Found a better plugin</label><br>
            <textarea name="grp_reason_long" id="grp_reason_long" placeholder="Please specify other reasons here" maxlength="500" cols="80" rows="5"></textarea><br>
            <input type="submit" value="Submit" />
            <button id="cancel-deactivation">Cancel</button>
          </form>
          <style>
          #deactivation-form-container {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.3);
            z-index: 9999;
          }
        </style>
        `;
        
        // append form container to body
        document.body.appendChild(formContainer);
    
        // handle form submission
        var deactivationForm = document.querySelector('#deactivation-form');
        deactivationForm.addEventListener('submit', function(event) {
          event.preventDefault();
          let formData = new FormData();
          let radioGroup = document.querySelectorAll('input[type="radio"][name="grp_reason_short"]');
          let entry = false;
          radioGroup.forEach(function(radio) {
            if (radio.checked) {
              formData.append('grp_reason_short', radio.value);
              entry = true;
            }
          });
          let textarea = document.querySelector('textarea[name="grp_reason_long"]');
          if (textarea.value.trim() !== '') {
            formData.append('grp_reason_long', textarea.value);
            entry = true;
          }
          if(entry){
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'https://programmiere.de/GDPRCompliantRecaptcha/update.php', true);
            xhr.onload = () => {
              if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
              } else {
                console.log("Error: " + xhr.statusText);
              }
            };
            xhr.onerror = () => {
              console.log("Error: " + xhr.statusText);
            };
            xhr.send(formData);
          }

          // deactivate the plugin after form submission
          window.location.href = urlRedirect;
        });
    
        // handle cancel button click
        var cancelButton = document.querySelector('#cancel-deactivation');
        cancelButton.addEventListener('click', function(event) {
            event.preventDefault();
            document.body.removeChild(formContainer);
        });
    
        // show form container
        formContainer.style.display = 'block';
      }, {capture: true});

}