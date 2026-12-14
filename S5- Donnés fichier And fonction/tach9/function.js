function calculatetotal(notes) {
    let some = 0;
    
    for (let note of notes) {
        some += note;
    };
    
    return some;
};

function compteradmis(notes) {
    let counter = 0;
    
    for (let note of notes) {
        if (note >= 10) {
            counter++;
        };
    };
    
    return counter;
};

function calculatemoyen(notes) {
    let result1 = calculatetotal(notes);
    return result1 / notes.length;
};

function cherchelemeilleur(notes){
    let max=notes[0];
    for(let note of notes){
        if(note>max){
            max=note;
        };
    };
    return max;
};

function compternonadmis(notes) {
    let counter=0
    for(let note of notes){
        if(note<10){
            counter++;
        };
    };
    return counter;
};

function chercherPlusPetiteNote(notes){
    let min=notes[0];
    for(let note of notes){
        if (note<min){
            min=note;
        };
    };
    return min;
};

function compterNotesSup10(notes){
    let counter=0;
    for(let note of notes){
        if(note>10){
            counter++;
        };
    };
    return counter;
};

function compterNotesEgales10(notes){
    let counter=0;
    for(let note of notes){
        if(note===10){
            counter++;
        };
    };
    return counter;
};

function rechercherNote(notes, valeur){
    for(let note of notes){
        if(note===valeur){
            return true;
        };
    };
    return false;
};

function compterOccurrences(notes, valeur){
    let counter=0;
    for(let note of notes){
        if(note===valeur){
            counter++;
        };
    };
    return counter;
};

function obtenirNotesAdmis(notes){
    let notes2=[];
    for(let note of notes){
        if(note>=10){
            notes2.push(note);
        };
    };
    return notes2;
};

function obtenirNotesNonAdmis(notes){
    let notes2=[];
    for(let note of notes){
        if(note<10){
            notes2.push(note);
        };
    };
    return notes2;
};

function afficherresultat(notes) {
    let result1 = calculatetotal(notes);
    let result2 = compteradmis(notes);
    let result3 = calculatemoyen(notes);
    let result4= cherchelemeilleur(notes);
    let result5= compternonadmis(notes);
    let result6= chercherPlusPetiteNote(notes);
    let result7= compterNotesSup10(notes);
    let result8= compterNotesEgales10(notes);
    let result9= rechercherNote(notes, 3);
    let result10= compterOccurrences(notes, 6);
    let result11= obtenirNotesAdmis(notes);
    let result12= obtenirNotesNonAdmis(notes)
    
    return `
    Total:\t${result1},
    Numbers>=10:\t${result2},
    Average:\t${result3},
    Maximum:\t${result4},
    Non admis:\t${result5},
    Minimum:\t${result6},
    Numbers>10:\t${result7},
    Numbers=10:\t${result8},
    Fined:\t${result9},
    Occurrences:\t${result10},
    Notes admis:\t${result11},
    Notes non admis:\t${result12},
    `;
};

let notes = [12, 8, 15, 6, 19, 10, 14, 6];
console.log(afficherresultat(notes));