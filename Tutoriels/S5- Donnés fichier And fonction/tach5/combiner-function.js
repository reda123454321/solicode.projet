let numbers = [12, 5, 20, 8, 15, 10];
function calculatesum(numbers){
    let sum=0;
    for(let number of numbers){
        sum+=number;
    };
    return sum;
};
result4=calculatesum(numbers);

function findmaximum(numbers){
    let max=numbers[0];
    for(let number of numbers){
        if(number>max){
        max=number;
    };
    };
    return max;
};
result2=findmaximum(numbers);

function average(numbers){
    let result1=calculatesum(numbers);
    return result1/numbers.length;
};
result3=average(numbers);

console.log(`Sum : ${result4}`);
console.log(`Max : ${result2}`)
console.log(`Average : ${result3}`);
