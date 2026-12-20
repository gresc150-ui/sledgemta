const colors = {
    "v4grey1": [26, 27, 31],
    "v4grey2": [35, 39, 42],
    "v4grey3": [51, 53, 61],

    "v4grey4": [30, 33, 36],
    "v4midgrey": [84, 86, 93],

    "v4lightgrey": [186, 190, 196],

    "v4green": [60, 184, 130],
    "v4green-second": [60, 184, 170],

    "v4red": [243, 90, 90],
    "v4red-second": [250, 120, 95],

    "v4blue": [49, 154, 215],
    "v4blue-second": [49, 180, 225],

    "v4yellow": [243, 214, 90],
    "v4yellow-second": [250, 240, 130],

    "v4orange": [255, 149, 20],
    "v4orange-second": [250, 179, 40],

    "v4purple": [148, 60, 184],
    "v4purple-second": [182, 76, 226],
}


function renderSeeCode(el, content, editor) {
    let headers = [];

    el = document.getElementById(el);

    content = content.split("\n");

    el.innerHTML = "";

    let ind = 0;
    let indOn = false;

    let tagBold = false;
    let tagItalic = false;
    let tagColor = false;
    let tagColorInput = false;
    let tagUrl = false;
    let tagSmall = false;

    for(let i=0; i<content.length; i++)
    {
        let plusInd = false;
        let nEl = "p";
        let data = "";
        let head = 0;
        let ncl = false;
        let create = false;

        data = content[i].trim();

        let tags = [];

        if(data.substring(0,4) == "ind#")
        {
            data = data.slice(4).trim();
            indOn = !indOn;
        }

        if(data.substring(0,4) == "ncl#")
        {
            data = data.slice(4).trim();
            ncl = true;
        }

        if(data.substring(0,3) == "+i#")
        {
            data = data.slice(3).trim();
            plusInd = true;
        }

        if(data.substring(0,3) == "###")
        {
            nEl = "h4";
            data = data.slice(3).trim();
            head = 3;
            ind = head-1;
            tags.push("h3");
        }
        else if(data.substring(0,2) == "##")
        {
            nEl = "h3";
            data = data.slice(2).trim();
            head = 2;
            ind = head-1;
            tags.push("h2");
        }
        else if(data.substring(0,1) == "#")
        {
            nEl = "h2";
            data = data.slice(1).trim();
            head = 1;
            ind = head-1;
            tags.push("h1");
        }

        nEl = document.createElement(nEl)


        if(editor)
        {
            nEl.setAttribute("data-block", head);

            if(plusInd)
            {
                nEl.setAttribute("data-plus-ind", "true");
                tags.push("+i");
            }
            else
                nEl.setAttribute("data-plus-ind", "false");

            if(ncl)
            {
                nEl.setAttribute("data-ncl", "true");
                tags.push("ncl");
            }
            else
                nEl.setAttribute("data-ncl", "false");

            if(indOn)
            {
                nEl.setAttribute("data-ind-on", "true");
                tags.push("ind!");
            }
            else
                nEl.setAttribute("data-ind-on", "false");
        }

        if(data.substring(0,2) == "c#")
        {   
            nEl.style.textAlign = "center";
            data = data.slice(2).trim();

            if(editor)
            {
                nEl.setAttribute("data-center", "true");
                tags.push("center");
            }
        }
        else if(editor)
            nEl.setAttribute("data-center", "false");

        if(tags.length > 0)
            nEl.setAttribute("data-tag", tags.join(","));
        else
            nEl.removeAttribute("data-tag");

        data = data.trim();

        let match;

        while(match = data.match(/\[\[(.+?)\]\]/))
        {

            let text = data.substring(0, match.index);
            data = data.slice(match.index+match[0].length);

            if(text.length > 0)
            {
                create = true;
                let newText = document.createElement(((tagUrl && !editor) && "a" || "span"));
                
                if(editor)
                {
                    if(tagUrl)
                        newText.setAttribute("data-url", "true");
                    else
                        newText.setAttribute("data-url", "false");

                    if(tagBold)
                        newText.setAttribute("data-bold", "true");
                    else
                        newText.setAttribute("data-bold", "false");

                    if(tagItalic)
                        newText.setAttribute("data-italic", "true");
                    else
                        newText.setAttribute("data-italic", "false");

                    if(tagColorInput)
                        newText.setAttribute("data-color", tagColorInput);
                    else
                        newText.setAttribute("data-color", "nocol");

                    if(tagSmall)
                        newText.setAttribute("data-small", "true");
                    else
                        newText.setAttribute("data-small", "false");
                }

                if(tagUrl)
                    newText.href = text;

                if(tagBold)
                    newText.style.fontWeight = "bold";

                if(tagItalic)
                    newText.style.fontStyle = "italic";

                if(tagColor != "#ffffff" && tagColor != "#fff")
                    newText.style.color = tagColor;

                if(tagSmall)
                    newText.style.fontSize = "85%";

                newText.innerText = text;
                nEl.appendChild(newText);
            }

            if(match[1] == "**")
                tagBold = !tagBold;
            else if(match[1] == "*")
                tagItalic = !tagItalic;
            else if(match[1] == "href")
                tagUrl = !tagUrl;
            else if(match[1] == "sm")
                tagSmall = !tagSmall;
            else if(match[1] == "nocol")
            {
                tagColor = false;
                tagColorInput = false;
            }
            else if(colors[match[1]])
            {
                tagColor = "rgb(" + colors[match[1]].join(",") + ")";
                tagColorInput = match[1];
            }
            else if(match[1].substring(0,1) == "#")
            {
                tagColor = match[1];
                tagColorInput = match[1];
            }

            //break;
        }

        if(data.length > 0)
        {
            create = true;
            let newText = document.createElement(((tagUrl && !editor) && "a" || "span"));
                
            if(tagUrl)
                newText.href = text;
                
            if(tagBold)
                newText.style.fontWeight = "bold";

            if(tagItalic)
                newText.style.fontStyle = "italic";

            if(tagColor)
                newText.style.color = tagColor;

            if(tagSmall)
                newText.style.fontSize = "85%";

            if(editor)
            {
                if(tagUrl)
                    newText.setAttribute("data-url", "true");
                else
                    newText.setAttribute("data-url", "false");

                if(tagBold)
                    newText.setAttribute("data-bold", "true");
                else
                    newText.setAttribute("data-bold", "false");

                if(tagItalic)
                    newText.setAttribute("data-italic", "true");
                else
                    newText.setAttribute("data-italic", "false");

                if(tagColorInput)
                    newText.setAttribute("data-color", tagColorInput);
                else
                    newText.setAttribute("data-color", "nocol");

                if(tagSmall)
                    newText.setAttribute("data-small", "true");
                else
                    newText.setAttribute("data-small", "false");
            }

            newText.innerText = data;
            nEl.appendChild(newText);
        }

        if(create)
        {
            if(head && !ncl)
            {
                let name = nEl.innerText.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").split(" ").join("-").replace(/[^a-zA-Z0-9-]/g, "");

                nEl.setAttribute("id", name)
                nEl.setAttribute("name", name)

                headers.push([head, nEl.innerText, name]);
            }
            
            if(indOn)
                nEl.style.marginLeft = (ind + (plusInd && 1 || 0)) * 1.25 + "rem";

            el.appendChild(nEl);
        }
        else if(editor)
        {
            let ctrlDiv = document.createElement("div");
            ctrlDiv.style.display = "none";
            ctrlDiv.setAttribute("data-newline", "true");
            el.appendChild(ctrlDiv);
        }
    }

    el.style.display = "block";

    return headers;
}


function processContentList(el, headers)
{
    let contList = document.getElementById(el, headers);
    
    contList.innerHTML = "";

    for(let i=0; i<headers.length; i++)
    {
        let nEl = document.createElement("a");

        nEl.href = "#" + headers[i][2];
        nEl.innerText = headers[i][1];                    
        nEl.style.display = "inline-block";
        nEl.style.marginLeft = (headers[i][0]-1) * 1.25 + "rem";

        contList.appendChild(nEl);
        contList.appendChild(document.createElement("br"));
    }
}