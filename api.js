/* ==========================================================
   api.js - shared XMLHttpRequest helper for JSON API calls.
   Uses the XMLHttpRequest pattern taught in the Ajax lecture:
   create -> open -> send -> process the callback response.
   ========================================================== */

function requestJSON(method, url, data, onSuccess, onError) {
  var xhr = new XMLHttpRequest();
  xhr.open(method, url, true); // true means asynchronous request
  xhr.setRequestHeader("Accept", "application/json");

  if (data !== null && data !== undefined) {
    xhr.setRequestHeader("Content-Type", "application/json; charset=UTF-8");
  }

  xhr.onload = function () {
    var response;
    try {
      response = JSON.parse(xhr.responseText);
    } catch (error) {
      response = { success: false, message: "The server returned an unreadable response." };
    }

    if (xhr.status >= 200 && xhr.status < 300 && response.success !== false) {
      if (typeof onSuccess === "function") onSuccess(response, xhr);
    } else if (typeof onError === "function") {
      onError(response, xhr);
    }
  };

  xhr.onerror = function () {
    if (typeof onError === "function") {
      onError({ success: false, message: "Could not connect to the server. Check that Apache and MySQL are running." }, xhr);
    }
  };

  xhr.send(data === null || data === undefined ? null : JSON.stringify(data));
  return xhr;
}
