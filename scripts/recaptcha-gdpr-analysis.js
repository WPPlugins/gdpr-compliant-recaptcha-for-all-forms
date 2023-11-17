var gdpr_compliant_recaptcha_analysis = {
    jsonArray : [],
    patterns : [],
    actions : [],
    originalXhrOpen : XMLHttpRequest.prototype.open,
    originalXhrSend : XMLHttpRequest.prototype.send,
    originalFetch : window.fetch,//.bind(window),
    /** Functions to intercept submit actions */
    handleFormSubmission : function(form) {
        //The function is either called from a trigger that is passing an event containing the form, or by the overwritten submit function passing the form directly
        if (form instanceof Event) {
            form = form.target;
        }
        // Get the form's action attribute
        const formAction = form.getAttribute('action');
        const isHttpOrRelativeUrl = formAction && (/^https?:\/\//i.test(formAction) || formAction.startsWith('/'));

        // If the action attribute is an HTTP URL or a relative URL, show user confirmation
        if (isHttpOrRelativeUrl) {
            /*const url = new URL(formAction, window.location.origin);
            const urlSearchParams = url.searchParams;
            // Get existing parameters from the form's action URL
            const existingParameters = {};
            for (const [key, value] of urlSearchParams.entries()) {
                existingParameters[key] = value;
            }*/

            // Get form data and convert it to JSON format
            const formData = new FormData(form);
            let formDataJSON = {};
            // Include existing parameters in formDataJSON
            //Object.assign(formDataJSON, existingParameters);
            formData.forEach((value, key) => {
                if(key.includes('[')){
                    formDataJSON = gdpr_compliant_recaptcha_analysis.mergeNestedArrays(formDataJSON, gdpr_compliant_recaptcha_analysis.convertStringToJsonObject(key, value));
                }else{
                    formDataJSON[key] = value;
                }
            });

            // Add input fields of type "submit" to formDataJSON
            const submitButtons = form.querySelectorAll('input[type="submit"][name], button[type="submit"][name]');
            submitButtons.forEach(submitButton => {
                if(submitButton.name.includes('[')){
                    formDataJSON = gdpr_compliant_recaptcha_analysis.mergeNestedArrays(formDataJSON, gdpr_compliant_recaptcha_analysis.convertStringToJsonObject(submitButton.name, submitButton.value));
                }else{
                    formDataJSON[submitButton.name] = submitButton.value;
                }
            });
            gdpr_compliant_recaptcha_analysis.updateJSONObject(formDataJSON, true)
            const formDataBase64 = btoa(JSON.stringify(gdpr_compliant_recaptcha_analysis.jsonArray));
            form.setAttribute('action', `${formAction}?recaptcha_analysis_data=${formDataBase64}`);
        }
    },
    //Checks whether a JSON object 1 is comletely inherited in an JSON object 2 and if so, in addition results a JSON that contains the diff
    compareJSONObjects : function(obj1, obj2, ignoreNull = false) {
        function recursiveComparison(obj1, obj2, ignoreNull) {
            for (const key in obj1) {
                if (obj1.hasOwnProperty(key)) {
                    if (!obj2.hasOwnProperty(key)) {
                        return false;
                    }
                    if (typeof obj1[key] === 'object' && obj1[key] !== null) {
                        if (!recursiveComparison(obj1[key], obj2[key])) {
                            return false;
                        }
                    } else {
                        if(!(ignoreNull && (obj1[key] === null || obj1[key] === undefined))){
                            if (obj1[key] !== obj2[key]) {
                                return false;
                            }
                        }
                    }
                }
            }
            return true;
        }

        function findMissingElements(obj1, obj2) {
            const diff = {};
            for (const key in obj2) {
                if (obj2.hasOwnProperty(key)) {
                    if (!obj1.hasOwnProperty(key)) {
                        diff[key] = obj2[key];
                    } else if (typeof obj2[key] === 'object' && obj2[key] !== null) {
                        const nestedDiff = findMissingElements(obj1[key], obj2[key]);
                        if (Object.keys(nestedDiff).length > 0) {
                            diff[key] = nestedDiff;
                        }
                    }
                }
            }
            return diff;
        }

        const areEqual = recursiveComparison(obj1, obj2, ignoreNull);
        let missingElements = {};
        if( areEqual )
            missingElements = findMissingElements(obj1, obj2);

        return { result: areEqual, json: obj1, diff: missingElements };
    },
    //Updating the array of JSON objects
    updateJSONObject : function (newJsonObject, submission = false, ajax = false, assign = false) {
        let found = false;
        let wp_ajax = ajax && newJsonObject.hasOwnProperty('action') ? true : false;
        for (const key in gdpr_compliant_recaptcha_analysis.jsonArray) {
            result = gdpr_compliant_recaptcha_analysis.compareJSONObjects(newJsonObject, gdpr_compliant_recaptcha_analysis.jsonArray[key]['json']);
            if( !result['result'] )
                result = gdpr_compliant_recaptcha_analysis.compareJSONObjects(gdpr_compliant_recaptcha_analysis.jsonArray[key]['json'], newJsonObject);
            if( result['result'] ){
                gdpr_compliant_recaptcha_analysis.jsonArray[key]['json'] = result['json'];
                gdpr_compliant_recaptcha_analysis.jsonArray[key]['diff'] = result['diff'];
                if(submission)
                    gdpr_compliant_recaptcha_analysis.jsonArray[key]['submission'] = submission;
                if(ajax)
                    gdpr_compliant_recaptcha_analysis.jsonArray[key]['ajax'] = ajax;
                if(wp_ajax)
                    gdpr_compliant_recaptcha_analysis.jsonArray[key]['wp_ajax'] = wp_ajax;
                found = true;
                break;
            }
        }
        if(!found){
            if(assign)
                gdpr_compliant_recaptcha_analysis.jsonArray = newJsonObject;
            else{
                gdpr_compliant_recaptcha_analysis.jsonArray.push({
                        json: newJsonObject, // jsonData object
                        diff: {}, // Additional meta information
                        checked: false,
                        found: false,
                        saved: false,
                        submission: submission,
                        ajax : ajax,
                        wp_ajax: wp_ajax,
                });
            }
        }
        gdpr_compliant_recaptcha_analysis.getPatterns();
        return found;
    },
    /**Checking whether for all recorded patterns that have not yet being checked, whether a recognition pattern exists already  */
    checkPatterns : function(){
        for (const key in gdpr_compliant_recaptcha_analysis.jsonArray) {
            if (gdpr_compliant_recaptcha_analysis.jsonArray.hasOwnProperty(key) && !gdpr_compliant_recaptcha_analysis.jsonArray[key]['checked']) {
                const currentJson = gdpr_compliant_recaptcha_analysis.jsonArray[key]['json'];
                // Compare the 'json' attribute of currentJson with each comparisonJson
                for (const patternKey in gdpr_compliant_recaptcha_analysis.patterns) {
                    const currentPattern = gdpr_compliant_recaptcha_analysis.patterns[patternKey];
                    if (gdpr_compliant_recaptcha_analysis.compareJSONObjects(currentPattern, currentJson, true)['result']) {
                        // Do something if they are equal
                        gdpr_compliant_recaptcha_analysis.jsonArray[key]['found'] = true;
                        break; // Exit the loop once a match is found
                    }
                }
                gdpr_compliant_recaptcha_analysis.jsonArray[key]['checked'] = true;
                if(!gdpr_compliant_recaptcha_analysis.jsonArray[key]['found'] && gdpr_compliant_recaptcha_analysis.jsonArray[key]['submission']){
                    alert( 'The following submission pattern will not yet being recognized by the spam check. Do you whish to add?:' + JSON.stringify(gdpr_compliant_recaptcha_analysis.jsonArray[key]['json']));
                }
            }
        }
    },
    /**Ajax-Call to get patterns and actions for submission type recognition */
    getPatterns : function(){
        fetch(gdpr_compliant_recaptcha_localized.admin_ajax + '?action=get_patterns', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
        })
        .then(response => response.json())
        .then(response => {
            gdpr_compliant_recaptcha_analysis.patterns = response.patterns;
            for (const key in gdpr_compliant_recaptcha_analysis.patterns) {
                gdpr_compliant_recaptcha_analysis.patterns[key] = JSON.parse(gdpr_compliant_recaptcha_analysis.patterns[key]);
            }
            gdpr_compliant_recaptcha_analysis.actions = response.actions;
            gdpr_compliant_recaptcha_analysis.checkPatterns();
        });
    },
    // Function to convert a nested name of an HTML element into a JSON object
    convertStringToJsonObject : function(inputString, value) {
        var keys = inputString.split(/\]\[|\[|\]/).filter(function(key) {
            return key.length > 0;
        });
        var result = {};

        keys.reduce(function(obj, key, index, array) {
            obj[key] = index === array.length - 1 ? value : {};
            return obj[key];
        }, result);

        return result;
    },
    // Merging nested objects
    deepMerge : function(target, source) {
        for (const key in source) {
            if (source.hasOwnProperty(key)) {
                if (typeof source[key] === 'object' && source[key] !== null) {
                    if (!target[key]) {
                        target[key] = Array.isArray(source[key]) ? [] : {};
                    }
                    gdpr_compliant_recaptcha_analysis.deepMerge(target[key], source[key]);
                } else {
                    target[key] = source[key];
                }
            }
        }
        return target;
    },
    // Merging nested and flat objects
    mergeNestedArrays : function(arr1, arr2) {
        let mergedArray;

        if (Array.isArray(arr1)) {
            mergedArray = [...arr1, ...arr2];
        } else if (typeof arr1 === 'object' && arr1 !== null) {
            mergedArray = Array.isArray(arr2) ? [...arr2] : [arr2];
            for (const key in arr1) {
                if (arr1.hasOwnProperty(key)) {
                    if( typeof arr1[key] !== 'object' ){
                        mergedArray.push({ [key]: arr1[key] });
                    }else{
                        mergedArray.push({ [key]: gdpr_compliant_recaptcha_analysis.deepMerge({}, arr1[key]) });
                    }
                }
            }
        } else {
            mergedArray = Array.isArray(arr2) ? [...arr2] : [arr2];
        }
        return mergedArray.reduce((merged, obj) => {
            gdpr_compliant_recaptcha_analysis.deepMerge(merged, obj);
            return merged;
        }, {});
    },
    //Converts form data to a JSON
    formToJSON : function(data){
        var jsonData;
        if (data instanceof FormData) {
            // If data is a FormData object, convert it to JSON
            jsonData = {};
            data.forEach(function(value, key) {
                if(key.includes('[')){
                    jsonData = gdpr_compliant_recaptcha_analysis.mergeNestedArrays(jsonData, gdpr_compliant_recaptcha_analysis.convertStringToJsonObject(key, value));
                }else{
                    jsonData[key] = value;
                }
            });
        } else if (typeof data === 'string') {
            // If data is a string, try to parse it as JSON
            try {
                jsonData = JSON.parse(data);
            } catch (error) {
                // If parsing fails, treat it as URL-encoded string
                jsonData = {};
                data.split('&').forEach(function(pair) {
                    pair = pair.split('=');
                    jsonData[pair[0]] = decodeURIComponent(pair[1] || '');
                });
            }
        } else if (typeof data === 'object') {
            // If data is already an object, keep it as is
            jsonData = data;
        }
        return jsonData;
    },
    //Function to overwrite XMLHttpRequests.send
    XMLHttpRequestSend : function(data){
        // Hier kannst du den ausgehenden Request-Body (data) bearbeiten oder loggen
        if (this._method === 'POST') {
            var jsonData = gdpr_compliant_recaptcha_analysis.formToJSON(data);
            var submission = false;
            var ajax = true;
            if (data && data instanceof FormData) {
                submission = true;
            }
            gdpr_compliant_recaptcha_analysis.updateJSONObject(jsonData, submission, ajax);
        }
        return gdpr_compliant_recaptcha_analysis.originalXhrSend.apply(this, arguments);
    },
    //Function to overwrite XMLHttpRequests.open
    XMLHttpRequestOpen : function(method, url){
        this._method = method;
        this._url = url;
        return gdpr_compliant_recaptcha_analysis.originalXhrOpen.apply(this, arguments);
    },
    //Function to overwrite window.fetch
    windowFetch : function(input, init) {
        // Hier kannst du die URL und Optionen des ausgehenden Requests bearbeiten oder loggen
        if (init && init.method && init.method.toUpperCase() === 'POST' && init.body) {
            var jsonData = gdpr_compliant_recaptcha_analysis.formToJSON(init.body);
            var submission = false;
            var ajax = true;
            if (init.body && init.body instanceof FormData) {
                submission = true;
            }
            gdpr_compliant_recaptcha_analysis.updateJSONObject(jsonData, submission, ajax);
        }
        return gdpr_compliant_recaptcha_analysis.originalFetch.apply(this, arguments);
    },
    //Function to initiate the analysis on the load page event
    initiateAnalysis : function(){
        // Check previously recorded post requests
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('recaptcha_analysis_data')) {
            gdpr_compliant_recaptcha_analysis.updateJSONObject(JSON.parse(atob(urlParams.get('recaptcha_analysis_data'))), false, false, true);
        }

        // Attach event listeners for submits to all forms
        const pageForms = document.querySelectorAll('form');
        pageForms.forEach(form => {
            form.addEventListener('submit', gdpr_compliant_recaptcha_analysis.handleFormSubmission, false);
        });
        pageForms.forEach(form => {
            form.submit = function() {
                gdpr_compliant_recaptcha_analysis.handleFormSubmission(this);
                // Call the original submit method to submit the form
                HTMLFormElement.prototype.submit.call(this);
            };
        });

        // Overwrite standard XMLHttpRequest functions open and send to intercept post requests that use XMLHttpRequest
        XMLHttpRequest.prototype.open = gdpr_compliant_recaptcha_analysis.XMLHttpRequestOpen;
        XMLHttpRequest.prototype.send = gdpr_compliant_recaptcha_analysis.XMLHttpRequestSend;
        // Overwrite standard fetch function to intercept post requests that use fetch
        window.fetch = gdpr_compliant_recaptcha_analysis.windowFetch;
    },
}

window.addEventListener( 'load', gdpr_compliant_recaptcha_analysis.initiateAnalysis);

const nestedObject = {
    key1: 'value1',
    key2: {
        nestedKey1: 'nestedValue1',
        nestedKey2: 'nestedValue2'
    },
    key3: 'value3'
};

function createFormForNestedObject(obj, parentKey = null, form) {
    if(!parentKey){
        const tableHeadings = ["Choose for pattern", "Key", "Choose for pattern", "Value"];

        // Erstelle die Kopfspalte der Tabelle
        const thead = document.createElement("thead");
        const headingRow = document.createElement("tr");
    
        tableHeadings.forEach(headingText => {
            const th = document.createElement("th");
            th.textContent = headingText;
            headingRow.appendChild(th);
        });
    
        thead.appendChild(headingRow);
        form.appendChild(thead);
    }

    for (const key in obj) {
        if (obj.hasOwnProperty(key)) {
            const fullPath = parentKey ? `${parentKey}_${key}` : key;
            const value = obj[key];

            // Nur Eingabefelder für einfache Werte erstellen, nicht für verschachtelte Objekte
            if (typeof value !== "object" || value === null) {
                // Erstelle eine Zeile in der Tabelle
                const row = document.createElement("tr");

                // 1. Spalte: Checkbox für den Key
                const keyCheckboxCell = document.createElement("td");
                const keyCheckbox = document.createElement("input");
                keyCheckbox.type = "checkbox";
                keyCheckbox.id = `key_check_${fullPath}`;
                keyCheckbox.name = `key_check_${fullPath}`;
                keyCheckbox.value = fullPath;
                keyCheckboxCell.appendChild(keyCheckbox);
                row.appendChild(keyCheckboxCell);

                // 2. Spalte: Eingabefeld für den Key
                const keyInputCell = document.createElement("td");
                const keyInput = document.createElement("input");
                keyInput.type = "text";
                keyInput.id = `key_input_${fullPath}`;
                keyInput.name = `key_input_${fullPath}`;
                keyInput.value = fullPath;
                keyInputCell.appendChild(keyInput);
                row.appendChild(keyInputCell);

                // 3. Spalte: Checkbox für den Wert
                const valueCheckboxCell = document.createElement("td");
                const valueCheckbox = document.createElement("input");
                valueCheckbox.type = "checkbox";
                valueCheckbox.id = `value_check_${fullPath}`;
                valueCheckbox.name = `value_check_${fullPath}`;
                valueCheckbox.value = value;
                valueCheckboxCell.appendChild(valueCheckbox);
                row.appendChild(valueCheckboxCell);

                // 4. Spalte: Eingabefeld für den Wert
                const valueInputCell = document.createElement("td");
                const valueInput = document.createElement("input");
                valueInput.type = "text";
                valueInput.id = `value_input_${fullPath}`;
                valueInput.name = `value_input_${fullPath}`;
                valueInput.value = value;
                valueInputCell.appendChild(valueInput);
                row.appendChild(valueInputCell);

                // Füge die Zeile der Tabelle hinzu
                form.appendChild(row);
            }

            // Wenn es sich um ein verschachteltes Objekt handelt, rufe die Funktion rekursiv auf
            if (typeof value === "object" && value !== null) {
                createFormForNestedObject(value, fullPath, form);
            }
        }
    }
}

// Dynamisches Erzeugen des Div-Elements
const gdprContainer = document.createElement("div");
gdprContainer.id = "gdpr-analysis-container";
document.body.appendChild(gdprContainer);

// Dynamisches Erzeugen des Formulars im Div-Element
const gdprForm = document.createElement("form");
gdprForm.id = "gdpr-analysis-form";
gdprContainer.appendChild(gdprForm);

// Dynamisches Erzeugen der Tabelle im Formular
const gdprTable = document.createElement("table");
gdprTable.id = "gdpr-analysis-table";
gdprForm.appendChild(gdprTable);


// Funktion aufrufen, um das Formular zu erstellen
createFormForNestedObject(nestedObject, null, gdprTable);