let inventory = [
    "Laptop",
    "Mouse",
    "Keyboard",
    "Mouse",
    "Monitor",
    "Mouse",
    "Webcam"
];
inventory.push("Headphones", "Microphone");
let check=inventory.indexOf("Mouse");
inventory.splice(check,1);
let check2=inventory.indexOf("Mouse");
inventory.splice(check2,1);
let check3=inventory.indexOf("Mouse");
inventory.splice(check3,1);
let check4=inventory.indexOf("Tablet")
if(check4!==-1){
    inventory.splice(check4,1)
}
else{
    inventory.push("Tablet")
};
let check5=inventory.indexOf("Keyboard");
if(check5!==-1){
    console.log("keyboard is fined!")
}
else{
    console.log("keyboard undefinded in array!")
}
console.log(inventory);
