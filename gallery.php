<?PHP
require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
session_regenerate_id(true);
db_connect('media');

$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';

html_head(SITE_TITLE); 

$html_code = '<form id="form1" name="form1" method="post" action="gallery.php"><input type="text" name="search" id="textfield" /><input type="submit" name="find_it" id="button" value="Submit" /></form>';

echo $html_code;

if (!empty($_POST['rate']) && (validate_user(@$_SESSION['user_id'], $member_status)))
{
	submit_vote();
}
else if (!empty($_POST['flag']) && (validate_user(@$_SESSION['user_id'], $member_status)))
{
	submit_vote('flag');
}
else if (!empty($_POST['positive_rating']) && (validate_user(@$_SESSION['user_id'], $member_status)))
{
	submit_vote('+');
}
else if (!empty($_POST['negative_rating']) && (validate_user(@$_SESSION['user_id'], $member_status)))
{
	submit_vote('-');
}
if (!empty($_GET['pic'])) // This is what happens when the person clicks on a picture
{
	// An adjusted pic is shown (to save bandwidth). Check if it exists
	$image_name = max_length($_GET['pic'], 51);
	$execute = db_query("SELECT file_name, media_type from media_uploadedmedia where file_name = '{$image_name}'");
	$exists = mysql_fetch_assoc($execute);
	
	// This processes any form submitted comments, if any (DO NOT MOVE)
	submit_comment($image_name);

	// If an entry was found, then a pic already exists
	if ($exists != 0) 
	{
		// Optimize image is always shown first
		$picture = ROOT . ADJUSTED_PIC_LOCATION. $exists['file_name'] . '.' .$exists['media_type'];
		
		// Used to display image when changing the comment's page (See line 84 of file)
		$_SESSION['image_name'] = $image_name;
		
		// Display the image the user selected from the gallery
		if ($member_status != 'Guest_Only')
		{
			echo "<a href='gallery.php?com={$image_name}'><img src='{$picture}' border='0'/></a>";
		}
		else
		{
			echo "<img src='{$picture}' border='0'/>";
		}
	

		// Output the votes and tags associated with the image
		echo output_votes($image_name);
		
		if(validate_user(@$_SESSION['user_id'], $member_status))
		{
			echo  '<form id="form1" name="form1" method="post" action="?pic='.$image_name.'">
			<select name="rating" id="rating">
				<option>1</option>
				<option>2</option>
				<option>3</option>
				<option>4</option>
				<option SELECTED>5</option>
				<option>6</option>
				<option>7</option>
				<option>8</option>
				<option>9</option>
				<option>10</option>																																																
		    </select>
			<input type="hidden" name="article" value="'.$image_name.'"/>
			<input type="submit" name="rate" id="button" value="Rate It" />
			</form>' ;
		}
					
		if(validate_user(@$_SESSION['user_id'], $member_status))
		{
			echo '<form id="form1" name="form1" method="post" action="?pic='.$image_name.'">
			<input type="radio" name="report_type" id="radio" value="copyright" />Copyright Infringement
		<input type="radio" name="report_type" id="radio2" value="hate" />Depiction of Hate 
		<input type="radio" name="report_type" id="radio3" value="illegal" />Illegal 
		<input type="radio" name="report_type" id="radio5" value="spam" />Spam
		<input type="radio" name="report_type" id="radio4" value="18_content" />Rated 18+
		<input type="hidden" name="article" value="'.$image_name.'"/>
		<input type="submit" name="flag" id="button" value="Report" />
			</form>';
		}
		
		// then output the comments associated with the pic
		output_comments($image_name);
			
		unset($view_comments, $execute, $execution, $results, $comment_id);	
	}
	else
	{
		redirect_to(DEFAULT_REDIRECT);
	}
	
	db_close();	
}
else if(!empty($_GET['com']) && $member_status != 'Guest_Only')
{
// An adjusted pic is shown (to save bandwidth). Check if it exists
	$image_name = max_length($_GET['com'], 51);
	$execute = db_query("SELECT file_name, media_type from media_uploadedmedia where file_name = '{$image_name}'");
	$results = mysql_fetch_assoc($execute);
	
	// This processes any form submitted comments, if any (DO NOT MOVE)
	submit_comment($image_name);

	// If an entry was found, then a pic exists
	if ($results != 0) 
	{
		// Optimize image is always shown first
		/* 
			Don't apply full path when copying or creating files
			The action will fail if you try to do so
		*/
		$picture = ADJUSTED_PIC_LOCATION. $results['file_name'] . '.' .$results['media_type'];
		$cache_picture =  TEMP_PIC_LOCATION. $results['file_name'] . '.' .$results['media_type'];
		
		// If the file hasn't been created yet
		if (!file_exists($cache_picture))
		{
			// create the cache
			if (!copy ($picture, $cache_picture))
			{
				$fp = fopen($cache_picture, 'wb');	// This is a new temp file, resized
				fwrite($fp, $cache_picture);
				fclose($fp);
			}
		}
		
		// Used to display image when changing the comment's page (See line 84 of file)
		$_SESSION['image_name'] = $image_name;
		
		// Display the image the user selected from the gallery
		echo "<img src='{$cache_picture}' border='0'/>";
	

		// Output the votes and tags associated with the image
		echo output_votes($image_name);
		
		if(validate_user(@$_SESSION['user_id'], $member_status))
		{
			echo  '<form id="form1" name="form1" method="post" action="?pic='.$image_name.'">
			<select name="rating" id="rating">
				<option>1</option>
				<option>2</option>
				<option>3</option>
				<option>4</option>
				<option SELECTED>5</option>
				<option>6</option>
				<option>7</option>
				<option>8</option>
				<option>9</option>
				<option>10</option>																																																
		    </select>
			<input type="hidden" name="article" value="'.$image_name.'"/>
			<input type="submit" name="rate" id="button" value="Rate It" />
			</form>' ;
		}
					
		if(validate_user(@$_SESSION['user_id'], $member_status))
		{
			echo '<form id="form1" name="form1" method="post" action="?pic='.$image_name.'">
			<input type="radio" name="report_type" id="radio" value="copyright" />Copyright Infringement
		<input type="radio" name="report_type" id="radio2" value="hate" />Depiction of Hate 
		<input type="radio" name="report_type" id="radio3" value="illegal" />Illegal 
		<input type="radio" name="report_type" id="radio5" value="spam" />Spam
		<input type="radio" name="report_type" id="radio4" value="18_content" />Rated 18+
		<input type="hidden" name="article" value="'.$image_name.'"/>
		<input type="submit" name="flag" id="button" value="Report" />
			</form>';
		}
		
		// then output the comments associated with the pic
		output_comments($image_name);
			
		unset($view_comments, $execute, $execution, $results, $comment_id);	
	}
	
	db_close();	
		
}

else // If there's not pic_id, then just display all the pics, (gallery mode)
{
	// Gets the current page the person is at. function dynamic_pagination_script needs this
	$current_page = !empty($_GET['page']) ? numbers_only($_GET['page']): 1;
	$value = '';

	// if [submit button]  find_it was initilized, then it's a filtered search
	if (!empty($_POST['find_it']))
	{
		$look_for = sanitize($_POST['search']);
		$value = dynamic_pagination_script ($look_for, $current_page,
		"SELECT 
			media_uploadedmedia.file_name, 
			media_uploadedmedia.media_type, 
			media_uploadedmedia.date_created, 
			member_person.user_name,
			media_imagetags.tags 
					
			FROM 
			media_uploadedmedia, 
			media_imagetags, 
			member_person
					
			WHERE 
			media_uploadedmedia.user_id = member_person.id 
			AND media_imagetags.file_name = media_uploadedmedia.file_name
			AND tags LIKE  ");
	}
	// get its value from the page numbers produced when in gallery mode after doing a filtered tag search
	else if (!empty($_GET['search']))
	{
		$look_for = sanitize($_GET['search']);
		$value = dynamic_pagination_script ($look_for, $current_page,
		"SELECT 
			media_uploadedmedia.file_name, 
			media_uploadedmedia.media_type, 
			media_uploadedmedia.date_created, 
			member_person.user_name,
			media_imagetags.tags 
					
			FROM 
			media_uploadedmedia, 
			media_imagetags, 
			member_person
					
			WHERE 
			media_uploadedmedia.user_id = member_person.id 
			AND media_imagetags.file_name = media_uploadedmedia.file_name
			AND tags LIKE ");
	}
	else // this is the default action. Gallery mode, unfiltered
	{
		$table_columns = 'media_uploadedmedia.file_name, 
			media_uploadedmedia.media_type, 
			media_uploadedmedia.date_created, 
			member_person.user_name,
			media_imagetags.tags ';
	
		$tables = 'media_uploadedmedia, 
			media_imagetags, 
			member_person';
	
		$where_condition = "WHERE media_uploadedmedia.user_id = member_person.id 
			AND media_imagetags.file_name = media_uploadedmedia.file_name
		ORDER BY media_uploadedmedia.date_created DESC";
		
		$value = pagination_script (PICTURES_PER_PAGE, $current_page, $table_columns, $tables, $where_condition);
	}
	$count=''; // A counter for determining how many pics per row will appear
	
	// this outputs the pictures depending on what block gets processed above
	while ($results = mysql_fetch_assoc($value['execution']))
	{
		$count++;
		if ($count < PICTURES_PER_ROW)
		{
			echo "<a href ='?pic=". $results['file_name']."'>";
				
			echo "<img src='". 
			ROOT . THUMBNAIL_PIC_LOCATION. $results['file_name'] . '.' .$results['media_type'];
			
			echo "' border='0'/></a>";
		}
		else
		{
			echo "<a href ='?pic=". $results['file_name']."'>";
				
			echo "<img src='". 
			ROOT . THUMBNAIL_PIC_LOCATION. $results['file_name'] . '.' .$results['media_type'];
			
			echo "' border='0'/></a>";
			
			$count = 0;
		}		
	}
	// If the person didn't initate a filtered search [find_it] or the number pages contain no reference to get_search
	if(empty($_POST['find_it']) && empty($_GET['search']))
	{
		// Print out the default number pages, unfilters
		numbered_pages ($value['total_pages'], $value['current_page'], 'page');
	}
	else
	{
		// It is a filtered search
		dynamic_numbered_pages($value['total_pages'], $value['current_page'], $look_for);
	}
	
	@$error_message = mysql_num_rows($value['execution']) == 0 ? "Nothing was found. Please try again." : '';
	
	echo @$error_message;	// Output any message intented for the user
	
	global_unset();
	db_close();
}

function output_comments($image_name)
{
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';
	
	$current_page = numbers_only(@$_GET['com']);
	$table_columns = 'media_comment.comment_content, 
	media_comment.date_created, 
	media_comment.id,
	member_person.user_name, 
	media_commentvotes.total_votes, 
	media_comment.date_edited';
	
	$tables = 'media_comment, 
	member_person, 
	media_commentvotes';
	
	$where_condition = "WHERE media_comment.post_id_origin='".$_SESSION['image_name']."'
	AND media_comment.id = media_commentvotes.comment_id
	AND media_comment.user_id = member_person.id ORDER BY media_comment.date_created DESC";
	
	// Determine how many pages there are, at the same time print out the comments relating to the image
	// tables being used: comment, user and comment_votes
	$value = pagination_script (COMMENTS_PER_ROW, $current_page, $table_columns, $tables, $where_condition);
				
	echo "<div>";
	$i = 0;
	while ($results = mysql_fetch_assoc($value['execution']))
	{
		$i++;
		echo "<A name='{$i}'><br/>Comment: ", db_output($results['comment_content'])."<br/></A>";
		echo "Date: ", db_output($results['date_created'])."<br/>";
		//echo "UserID: ",db_output($results['user_id'])."<br/>";
		echo "User Name: ", db_output($results['user_name'])."<br/>";
		//echo "Replying to: ",db_output($results['replying_to_comment'])."<br/>";
		//echo "Post Origin: ",db_output($results['post_id_origin'])."<br/>";
		//echo "IP ADRES: ",db_output($results['ip_address'])."<br/>";
		echo "RATING: ". db_output($results['total_votes']) ."<br/>";
		echo !empty($results['date_edited']) ? "Edited: ".db_output($results['date_edited'])."<br/>" : '';
		
		if(validate_user(@$_SESSION['user_id'], $member_status))
		{
			echo '<form id="form1" name="form1" method="post" action="#'.$i .'">
			<input type="hidden" name="comment" value="'.$results['id'].'"/>
			<input type="submit" name="positive_rating" id="button" value="+" />
			<input type="submit" name="negative_rating" id="button" value="-" />			
			</form>';
		}
	
							
	}
	// If the user isn't logged in, then they not allow to SEE the form for making comments
	if(validate_user(@$_SESSION['user_id'], $member_status))
	{
		echo "<form id='form1' name='form1' method='post' action='?pic={$image_name}'>";
		echo '<textarea name="comment" id="textarea" cols="45" rows="5"></textarea>';
		echo '<input type="submit" name="new_comment" id="button" value="Submit" />';
		echo '</form>';
	}
	else
	{
		echo 'Please sign-in to vote';
	}		
	echo "</div>";

	// Use the data obtained by pagination_script to print out pages for the comment produced
	numbered_pages ($value['total_pages'], $value['current_page'], 'com');
}
function submit_comment($object_id)
{
	// Guest are not allowed to post any comments
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';
	$user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Guest_Only';
	$ip_address = max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);

	// If the comment is not empty, if the user has a clean status, and user hasn't posted anything in a while (spam)
	if(!empty($_POST['new_comment']) && validate_user(@$_SESSION['user_id'], $member_status) && anti_spam_timer ($user_id, $member_status, $ip_address))
	{	
		db_connect('media'); 
	 	$execute = db_query("SELECT * from media_uploadedmedia where file_name = '{$object_id}'");
		$exists = mysql_num_rows($execute);
	
		if ($exists != 0) 
		{
			$results			= mysql_fetch_assoc($execute);
			
			$generated_id 		= random_char_generator(ID_LENGTH);
			$generated_id 		= chk_rand_duplicate ($generated_id, "SELECT id FROM media_comment WHERE id='{$generated_id}'");
	
			$comment_text		= max_length ($_POST['comment'], MAX_LENGTH_COMMENT);
		
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
			
			$owner_user_id		= $results['user_id'];	// NO NEED TO SANITIZE CUZ IT COMES FROM THE DATABASE
			$commenter_user_id	= !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Guest_Only'; // NO NEED TO SANITIZE
			$is_mother			= 9; // 9 = NOT APPLICABLE
			$comment_root_mother= $generated_id; // NO (NOT THE FIRST COMMENT TO REPLY TO ANOTHER EXISTING COMMENT)
			$replying_to_comment= 0; // NO (NOT REPLYING TO ANY COMMENTS)
			$post_id_origin		= $object_id;
			
			db_query("Insert into media_comment
			(id,
			comment_content,
			date_created,
			user_id,
			commenter_user_id,
			is_mother,
			comment_root_mother,
			replying_to_comment,
			post_id_origin,
			ip_address)
			
			Values (
			'{$generated_id}',
			'{$comment_text}', 
			'{$date_created}', 
			'{$owner_user_id}',
			'{$commenter_user_id}',									 
			'{$is_mother}',
			'{$comment_root_mother}',
			'{$replying_to_comment}',
			'{$post_id_origin}',
			'{$ip_address}')
			");
			
			db_query("Insert into media_commentvotes (comment_id) Values ('{$generated_id}')");
			
			echo "Post is a success";
		}
		else
		{
			echo 'An error has occured';
		}
		
	}
	else
	{
		echo 'please wait before posting again.';
	}
	// spam filter makes current database set to user, must change back to media
	db_connect('media'); 
}
function output_votes($image_name)
{
	$execute = db_query ("SELECT * from media_imagevotes, media_imagetags 
	where media_imagevotes.file_name = media_imagetags.file_name AND media_imagevotes.file_name = '{$image_name}'");
	
	while($results = mysql_fetch_assoc($execute))
	{
		$average_rating = @($results['tallied_vote_value'] / $results['total_votes']). '<br/>';
		$tags = db_output($results['tags']). '<br/>';
	}
	
	$string = $average_rating. $tags;
	
	return $string;

}
function submit_vote ($vote_type = '')
{
	$user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : sha1(max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP));
	if($vote_type == '+' || $vote_type == '-')	// Was the user giving a rating to the comment a user has made?
	{	
		$comment_id = !empty($_POST['comment']) ? max_length($_POST['comment'], FILE_NAME_LENGTH) : 0;
		
		$execute = db_query ("SELECT * from media_votehistory WHERE sub_com_id='{$comment_id}' 
		AND type = 'comment'
		AND user_id = '".$user_id."'");
		$exists = mysql_num_rows ($execute);
		
		if ($comment_id !='0' && $exists == 0)
		{
			// Increase or decrease the value of the total_votes the image has
			// This statement traslates as: UPDATE [table] SET [votes] = [votes] [a plus/a minus] 1 WHERE comment_id='id'
			db_query("UPDATE media_commentvotes SET total_votes = total_votes {$vote_type} 1 WHERE comment_id='{$comment_id}'");
			// Then keep track of whether or not the user has voted already on a special table
			db_query("INSERT INTO media_votehistory (sub_com_id, type, user_id) 
			VALUES ('{$comment_id}', 'comment', '".$user_id."')");
		}
		else
		{
			echo 'you voted already';
		}
	}
	else if ($vote_type == 'flag')	// Did the user marked the post as a 'flag'?
	{
		$article_id = !empty($_POST['article']) ? max_length($_POST['article'], FILE_NAME_LENGTH) : 0;
		switch ($_POST['report_type'])
		{
			case 'copyright':
				$flag_column = 'copyright';
				break;
			case 'hate':
				$flag_column = 'hate';
				break;
			case 'illegal':
				$flag_column = 'illegal';
				break;
			case 'spam':
				$flag_column = 'spam';
				break;
			case '18_content':
				$flag_column = '18_content';
				break;
			default:																
				$flag_column = '';
		}
		
		$execute = db_query ("SELECT * from media_votehistory WHERE sub_com_id='{$article_id}' 
		AND type = 'flag'
		AND user_id = '".$user_id."'");
		$exists = mysql_num_rows ($execute);
		
		// Three types of checks occur:
			// It makes sure the article_id is not 0 (a trap occurs on line 482
			// It's checks to see if the $flag_column
		if ($article_id !='0' && !empty($flag_column) && $exists == 0)
		{
			db_query("UPDATE media_imageflags SET {$flag_column} = {$flag_column} + 1 WHERE file_name='{$article_id}'");
			db_query("INSERT INTO media_votehistory (sub_com_id, type, user_id) 
			VALUES ('{$article_id}', 'flag', '".$user_id."')");
		}
		else
		{
			echo 'you voted already';
		}
	}
	else	// Was the user rating the actual picture?
	{
		$comment_id = !empty($_POST['article']) ? max_length($_POST['article'], FILE_NAME_LENGTH) : 0;
		// Rating range are between 1 to 10
		$vote_value = !empty($_POST['rating'])  && $_POST['rating'] <= 10? numbers_only($_POST['rating']) : 5;
		
		$execute = db_query ("SELECT * from media_votehistory WHERE sub_com_id='{$comment_id}' 
		AND type = 'post'
		AND user_id = '".$user_id."'");
		$exists = mysql_num_rows ($execute);
		
		if ($comment_id !='0' && $vote_value !='0' && $exists == 0)
		{
			db_query("UPDATE media_imagevotes SET total_votes = total_votes + 1, tallied_vote_value = tallied_vote_value +'{$vote_value}' WHERE file_name='{$comment_id}'");
			db_query("INSERT INTO media_votehistory (sub_com_id, type, user_id) 
			VALUES ('{$comment_id}', 'post', '".$user_id."')");
		}
		else
		{
			echo 'you voted already';
		}
	}
}
html_foot();
?>
