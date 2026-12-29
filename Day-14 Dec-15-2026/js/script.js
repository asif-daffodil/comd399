// Function

function myInfo (msg1 = "Hello", msg2 = "Dhaka") {
    return msg1 + " " + msg2 + "!"
}

console.log(myInfo("Hello", "World"))
console.log(myInfo("Hello", "Universe"))
console.log(myInfo())
console.log(myInfo("Hi"))

const myInfo2 = function () {
    return "Functional expression"
}

const myInfo3 = () => {
    return "arrow function"
}

/* 
    const myInfo4 = (msg) => {
        return msg
    } 
*/

const myInfo4 = data => data

// Condition
if (4 < 3) {
    console.log("ha ha ha")
} else if (5 > 4) {
    console.log("he he he")
} else {
    console.log("ho ho ho")
}

const userRole = "Admin" 
switch (userRole) {
    case "User":
        console.log("Welcome User")
        break;

    case "Admin":
        console.log("Welcome Admin")
        break;

    default:
        console.log("Please login")
        break;
}

/* 
    if (5 > 4) {
        console.log("eta run hobe");
    } else {
        console.log("ota run hobe");
    } 
*/

const userMsg = (5 > 4) ? "eta run hobe":"ota run hobe"
console.log(userMsg)

// Array
const cities = ["Dhaka", "Rajhsahi", "Khulna", "Romgpur"]
console.log(cities[0]);

// Loop
let n = 0
while (n < 10) {
    console.log(n)
    n++
}

for (let i = 0; i < 10; i++) {
    console.log(i)
}

for (let i = 0; i < cities.length; i++) {
    console.log(cities[i]);
}

cities.forEach((ct, i) => {
    console.log((i+1) + ". " + ct);
})

