<?PHP

function sanitize($string)
{
//	$string = str_replace('#', '&#35;', $string);
	$string = str_replace(';', '&#59;', $string);		// Ending code
//	$string = str_replace('&', '&amp;', $string);
	$string = str_replace('`', '&#96;', $string);
	$string = str_replace('\'','&#39;', $string);		// signle Quotes
	$string = str_replace('"', '&quot;', $string);		// breaking quotes
	$string = str_replace('*', '&#42;', $string);
	$string = str_replace('%', '&#37;', $string);
	$string = str_replace('$', '&#36;', $string);
	$string = str_replace('!', '&#33;', $string);
	$string = str_replace('\\', '&#92;', $string);
	//$string = str_replace('/', '&#47;', $string);		// Comments
	$string = str_replace('{', '&#123;', $string);
	$string = str_replace('}', '&#125;', $string);
	$string = str_replace('+', '&#43;', $string);
	$string = str_replace('=', '&#61;', $string);
	//$string = str_replace('[', '&#91;', $string);
	//$string = str_replace(']', '&#93;', $string);
	$string = str_replace('<', '&lt;', $string);
	$string = str_replace('>', '&gt;', $string);
	//$string = str_replace('_', '&#95;', $string);
	$string = trim($string);
	
	return $string;
}
function revert ($string)
{
//	$string = str_replace('&amp;', '&', $string);
	$string = str_replace('&#59;', ';', $string);		// Ending code
	$string = str_replace('&#96;', '`', $string);
//	$string = str_replace('&#35;', '#', $string);
	$string = str_replace('&#39;', '\'', $string);		// signle Quotes
	$string = str_replace('&quot;', '"', $string);		// breaking quotes
	$string = str_replace('&#42;', '*', $string);
	$string = str_replace('&#37;', '%', $string);
	$string = str_replace('&#36;', '$', $string);
	$string = str_replace('&#33;', '!', $string);
	$string = str_replace('&#92;', '\\', $string);
	//$string = str_replace('&#47;', '/', $string);		// Comments
	$string = str_replace('&#123;', '{', $string);
	$string = str_replace('&#125;', '}', $string);
	$string = str_replace('&#43;', '+', $string);
	$string = str_replace('&#61;', '=', $string);
	//$string = str_replace('&#91;', '[', $string);
	//$string = str_replace('&#93;', ']', $string);
	$string = str_replace('&lt;', '<', $string);
	$string = str_replace('&gt;', '>', $string);
	//$string = str_replace('&#95;', '_', $string);
	$string = trim($string);
	
	return $string;
}
function numbers_only($string)
{
	$string = preg_replace('/[a-zA-z\`\~\!\@\#\$\%\^\*\(\)\;\,\.\'\/\_\-\"\\\{\}\+\=\[\]\<\>\?\&\:\|\ ]/', '', $string);
	$string = (int)$string; // THIS WAS ADD RECENTLY					
	return $string;											
}
function numbers_and_letters_only ($string)
{
	$string = preg_replace('#[\W\_]#', '', $string);
	return $string;
}
function pipe_to_table ($string)
{
	
	// Make PHP honor enter key made by inserting br tags
	$include_BR_Tags = nl2br($string);
	
	// Seperate the word inputted by the user and put each on into arrays
	$array_words = explode("|",$include_BR_Tags);

	// Automatically assign the first value in the array the openning tags for the table
	$array_words[1] = "<table border='1'><tr><td>". $array_words[1] . "</td>";
	
	// Count how many words there are and loop through each one array value
	// Array value zero is always blank, I had to skip ahead to the next one	
	for ($i = 2 ; $i < count($array_words) ; $i++)
	{
		// If it doesn't find the BR tags in the Array, then it means it's not the end of the table row
		if (!strstr($array_words[$i], "<br />"))
		{
			// Just add these values around the array to wrap the value inside a table cell
			$array_words[$i] = "<td>". $array_words[$i]. "</td>";
		}
		// But if you find this value and there's only one BR tags inside the array, that means it's just the end
		// of the table row, not the end of the entire table (nl2br adds extra BR tags to the last array value)
		else if (strstr($array_words[$i], "<br />") && substr_count($array_words[$i], "<br />") <= 1) 
		{
			// remove the BR tag and replace it with closing cell and row tags and open cell/row tags
			/////////////////////////////// FIND ///// REPLACE//////// APPEND ///////////////////////
			$array_words[$i] = str_replace("<br />", "", "<td>" .$array_words[$i]. "</td></tr><tr>");
			// APPEND: <TD> // ARRAY_WORDS[i] // REPLACED:	</td></tr><tr>
		}
		// If the count hasn't reached its end AND the array value contains a BR tag AND there's more than one BR tags in the array 
		// This block statement is for determining the best way to close off the table tag
		else if ($i != count($array_words) && strstr($array_words[$i], "<br />") && substr_count($array_words[$i], "<br />") > 1 ) 
		{
			// get the position of the FIRST occurance of the BR tags inside the array
			$br_position = strpos($array_words[$i], '<br />');
			// use that to get the WORDS ONLY out of the array and assign it to another value
			$last_text_in_cell = substr($array_words[$i], 0, $br_position);
			// get everything that wasn't taken and put them in another value
			$everthing_else_in_cell = substr($array_words[$i], $br_position, strlen($array_words[$i]));
			// remove all the etra <BR> tags remaining inside the last cell
			$everthing_else_in_cell = str_replace("<br />", "",  $everthing_else_in_cell);
				
			// 	If there are any remaining table left to be converted
			if ($i != (count($array_words)))
			{
				// Put the closing tags in and create new open table tags to start the next table
				$array_words[$i] = "<td>" . $last_text_in_cell. "</td></tr></table><p><div>". $everthing_else_in_cell ."</div></p><table border='1'><tr>";	
			}
			// But if this is the last table to be converted
			else
			{
				// Put the closing tags in only since this is the last tabke			
				$array_words[$i] = "<td>" . $last_text_in_cell. "</td></tr></table>". $everthing_else_in_cell;	
			}
		}
	
	}

	// Combine the newly parsed table								
	$new_string = implode($array_words);
	
	// And print it out
	return $new_string;

}
function img_tag ($string)
{

	// remnoves any extra white space the user might;ve inputted
	$string = trim($string);

	// This seperates the string in arrays based on where the IMG tags are placed
	$new_string = explode('[img]', $string);
	
	// number of img tags found. also serves as a counter for the loop below
	$num_tags = count($new_string);
	$i = 1;

	// A loop goes through the array based on how many IMG tags were in the string
	while($i < $num_tags)
	{
		// the end /img tags is search for first in each array index
		if (stristr($new_string[$i], '[/img]'))
		{
			$img_pos = stripos($new_string[$i], '[/img]');
			// This extracts the url from the string and seperates the rest of the string
			$url = substr($new_string[$i], 0, $img_pos);
			
			// This is incase the user doesn't correctly type [img][/img] 
			$orignal = stristr($new_string[$i], '[/img]', true);
			
			$overall_string_length = strlen($new_string[$i]);
			
			$remaining_text =  substr($new_string[$i], $img_pos, $overall_string_length);
			
			// The url is checked for any uneccessary spaces and removes them
			$url = str_replace(" ", "", $url);
			// This also converts the url into lowercase
			$url = strtolower($url);
			// and deletes any traces of javascript after converting the url into lowercase
			$url = str_ireplace("javascript", "", $url);

			// the length of the url is need in order to find out the file's extension
			$url_length = strlen($url);
			$file_extension = substr($url, $url_length - 3, $url_length);
			
			// at this point, the [/img] tag is no longer needed
			$remaining_text = str_ireplace ('[/img]', ' ', $remaining_text);
			
			// before doing anything else, we validate the link 
			if(@getimagesize($url))
			{
				// then we get the mime type of the file that was validated against
				$real_image = getimagesize($url);
				$mime_type = $real_image['mime'];
				
				// The mime type and extention is checked
				if ($real_image &&($file_extension == 'jpg' || $file_extension == 'gif' || $file_extension == 'png' || $file_extension == 'peg') &&
				($mime_type == 'image/jpeg' || $mime_type == 'image/gif' || $mime_type == 'image/png'))
				{
					$new_string[$i] = ' <img border="0" src="' . $url . '"/> ' . $remaining_text; 
				}
				else
				{
					$new_string[$i] =  $url . $remaining_text;
				}
			}
			else
			{
				$new_string[$i] =  $url . $remaining_text;
			}

		}
		else
		{
			$new_string[$i] = ' Picture ' . $remaining_text;
		}
		$i++;
	}
	// the string is recombined to include valid img src tags
	$string = implode ($new_string);

	return $string;
}
function auto_anchor ($string, $retrieve = 'text')
{
	$string = str_replace('#]', '</a></b>', $string);
		
	$new_string = explode('[#', $string);
	
	$i = 1;
	$anchor = '';
	$title = '';
	$intNumArray = count($new_string)- 1;
	while ($i <= $intNumArray)
	{
		$closing_tag_position = strpos($new_string[$i], '</a>');
		$title = substr($new_string[$i], 0, $closing_tag_position);
	
		$new_string[$i] = "<b><a name='step{$i}'> Step {$i} -" . $new_string[$i];
		
		$anchor .= "<a href='#step{$i}'>step {$i} - ".$title. "</a><br/>";
		
		$i++;
	}
	$string = implode($new_string);
	
	switch ($retrieve)
	{
		case 'text':
			$string = $string;
			break;
		
		case 'anchor':
			$string = $anchor;
			break;
			
		default:
			$string = $string;
			break;
			
	}
	
	return $string;
}
function content_validation ($string, $length, $retrieve = NULL) // used for entries made in content boxes (ie. blog posts)
{
	// what if it's not going into the database? You need to check for illegal HTML code
	$string = strip_tags($string); // remove html
	$string = substr($string, 0, $length); // create max length of chars
	$string = sanitize($string); // remove illegal char
	$string = mysql_real_escape_string($string); // do that thing
	$string = img_tag($string); // parse [img] tags
	
	if($retrieve != NULL)
	{
		// create anchors
		$string = auto_anchor($string, $retrieve);
	}

	return $string;
}
function content_revert($string)
{
	$string = stripslashes($string);
	$string = revert($string);
	// revert_img_tag
	// revert_auto_anchor
	
	return $string;
}
function prepare_for_edit ($string)
{
	$string = stripslashes($string);
	$string = str_replace('\\', '', $string);
	$string = revert($string);
	
	return $string;
	
}
function db_output ($string)
{
	$string = stripslashes($string); // 
	$string = nl2br($string);
	
	// DO NOT USE REVERT FUCNTION HERE PERSON COULD'VE INPUT ILLEGAL HTML CODE HERE
	
	return $string;
}
function max_length ($string, $length)
{
	// determine how long the string is suppose to be
	$string = substr($string, 0, $length); 
	// remove any illegal characters
	$string = sanitize($string);
	// do that thing that clean things going into the db
	$string = mysql_real_escape_string($string);
	
	return $string;
}


// mysql_real escape_string(filter($text));
?>