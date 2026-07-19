<?PHP
require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
session_regenerate_id(true);
db_connect('submission');

$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';

html_head(SITE_TITLE); 

$html_code = '<form id="form1" name="form1" method="post" action="content.php"><input type="text" name="search" id="textfield" /><select name="post_type" id="post_category">
		<option value="">All</option>
        <option value="tutorial">Tutorial</option>
        <option value="review">Review</option>
        <option value="stories">Fanfiction/Creative Writing</option>
    </select><input type="submit" name="find_it" id="button" value="Submit" /></form>';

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
if (!empty($_GET['data'])) // This is what happens when the person clicks on a picture
{
	// An adjusted pic is shown (to save bandwidth). Check if it exists
	$article_id = max_length($_GET['data'], ID_LENGTH);
	$execute = db_query("SELECT submission_id from writing_submissions where submission_id = '{$article_id}' and visible='1'");
	$exists = mysql_num_rows($execute);
	
	// This processes any form submitted comments, if any (DO NOT MOVE)
	submit_comment($article_id);
	
	// If an entry was found, then a cache was already created
	if ($exists != 0) 
	{
		$execute = db_query("
		
		SELECT 
		writing_submissions.post_title,
		writing_submissions.post_content,
		writing_submissions.post_type,
		writing_submissions.anchor_links,
		writing_submissions.date_created,
		writing_submissions.date_edited,
		writing_submissions.ratings_enabled,
		writing_submissions.comments_enabled,
		writing_tags.tags,
		member_person.user_name 
		
		FROM writing_submissions, member_person, writing_tags
		
		WHERE writing_submissions.user_id = member_person.id 
		AND writing_tags.submission_id = writing_submissions.submission_id 
		AND writing_submissions.submission_id = '{$article_id}' 
		
		AND visible='1'");
		
		while($results = mysql_fetch_assoc($execute))
		{
			$print_out = 'Post Title:'.db_output($results['post_title']). '<br/>';
			$print_out .= 'Post Content:'.db_output($results['post_content']). '<br/>';
			$print_out .= 'Post Type:'.db_output($results['post_type']). '<br/>';
			$print_out .= 'Anchor Links:'.db_output($results['anchor_links']). '<br/>';
			$print_out .= 'Date Created:'.db_output($results['date_created']). '<br/>';
			$print_out .= 'Date Edited:'.db_output($results['date_edited']). '<br/>';
			$print_out .= 'Rating Enabled:'.db_output($results['ratings_enabled']). '<br/>';
			$print_out .= 'Comments Enabled:'.db_output($results['comments_enabled']). '<br/>';
			$print_out .= 'User name:'.db_output($results['user_name']). '<br/>';
			$print_out .= 'tags:'.db_output($results['tags']). '<br/>';
			$print_out .= output_votes($article_id);
		}
		
		if (validate_user(@$_SESSION['user_id'], $member_status))
		{
			$print_out .= '<form id="form2" name="form2" method="post" 
			action="content.php?data='.$article_id.'">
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
				<input type="hidden" name="article" value="'.$article_id.'"/>
				<input type="submit" name="rate" id="button" value="Rate It" />
				</form>' ;
		}
		
		echo $print_out;

		if (validate_user(@$_SESSION['user_id'], $member_status))		
		{
		$flag_form = '<form id="form1" name="form1" method="post" action="content.php?data='.$article_id.'">
			<input type="radio" name="report_type" id="radio" value="copyright" />Copyright Infringement
		<input type="radio" name="report_type" id="radio2" value="hate" />Depiction of Hate 
		<input type="radio" name="report_type" id="radio3" value="illegal" />Illegal 
		<input type="radio" name="report_type" id="radio5" value="spam" />Spam
		<input type="radio" name="report_type" id="radio4" value="18_content" />Rated 18+
		<input type="hidden" name="article" value="'.$article_id.'"/>
		<input type="submit" name="flag" id="button" value="Report" />
			</form>';
			
			echo $flag_form;
		}
		
						
		// Output the votes and tags associated with the image
		
		
		$_SESSION['post_id'] = $article_id;
		$_SESSION['post_content'] = $print_out;
		
		
		output_comments($article_id);
	}
	else // Image cache has yet to exist. Create it first before before displaying credits
	{	
		echo 'Article not found. Please try again.';
	}
	db_close();	
}
else if(!empty($_GET['com'])) // THis makes it so that even if you view page 2 of the comment, the asociated post won't disappear
{
// Session['image'] note: I feel like altering the page links in output_image_comments, I decided to use Sessions to store the image's name. Probably could use dynamic_numbered_pages function to do the trick by storing the id name in a $_GET

	// First display the picture
	echo $_SESSION['post_content'];
	output_comments($_SESSION['post_id']);
		
}

else // If there's not pic_id, then just display all the pics, (gallery mode)
{
	// Gets the current page the person is at. function dynamic_pagination_script needs this
	$current_page = !empty($_GET['page']) ? numbers_only($_GET['page']): 1;
	$value = '';
	$post_category = '';
	switch (@$_POST['post_type'])
	{
		case 'tutorial':
		$post_category = "AND writing_submissions.post_type = 'tutorial'";
		break;
		
		case 'review':
		$post_category = "AND writing_submissions.post_type ='review'";
		break;
		
		case 'stories':
		$post_category = "AND writing_submissions.post_type ='stories'";
		break;
		
		default:
		$post_category = '';
		break;
	}

	// if [submit button]  find_it was initilized, then it's a filtered search
	if (!empty($_POST['find_it']))
	{
		$look_for = sanitize($_POST['search']);
		$value = dynamic_pagination_script ($look_for, $current_page,
		"SELECT 
		writing_submissions.post_title,
		writing_submissions.post_content,
		writing_submissions.post_type,
		writing_submissions.anchor_links,
		writing_submissions.date_created,
		writing_submissions.submission_id,				
		writing_tags.tags,
		member_person.user_name
		
		FROM writing_submissions, member_person, writing_tags
		
		WHERE writing_submissions.user_id = member_person.id 
		AND writing_tags.submission_id = writing_submissions.submission_id 
		{$post_category}
		
		AND visible='1'
			AND tags LIKE  ");
	}
	// get its value from the page numbers produced when in gallery mode after doing a filtered tag search
	else if (!empty($_GET['search']))
	{
		$look_for = sanitize($_GET['search']);
		$value = dynamic_pagination_script ($look_for, $current_page,
		"SELECT 
		writing_submissions.post_title,
		writing_submissions.post_content,
		writing_submissions.post_type,
		writing_submissions.anchor_links,
		writing_submissions.date_created,
		writing_submissions.submission_id,				
		writing_tags.tags,
		member_person.user_name
		
		FROM writing_submissions, member_person, writing_tags
		
		WHERE writing_submissions.user_id = member_person.id 
		AND writing_tags.submission_id = writing_submissions.submission_id 
		{$post_category}
		
		AND visible='1'
			AND tags LIKE ");
	}
	else // this is the default action. Gallery mode, unfiltered
	{
		$table_columns = 'writing_submissions.post_title,
		writing_submissions.post_content,
		writing_submissions.post_type,
		writing_submissions.anchor_links,
		writing_submissions.date_created,
		writing_submissions.submission_id,		
		writing_tags.tags,
		member_person.user_name';
	
		$tables = 'writing_submissions, member_person, writing_tags';
	
		$where_condition = "WHERE writing_submissions.user_id = member_person.id 
		AND writing_tags.submission_id = writing_submissions.submission_id 
		AND visible='1'
		ORDER BY writing_submissions.date_created DESC";
		
		$value = pagination_script (PICTURES_PER_PAGE, $current_page, $table_columns, $tables, $where_condition);
	}
	$count='';
	
	// this outputs the pictures depending on what block gets processed above
	while ($results = mysql_fetch_assoc($value['execution']))
	{	
		$string = 'Post Title:<a href="?data='.numbers_and_letters_only($results['submission_id']).'">'.db_output($results['post_title']). '</a><br/>';
		$string .= 'Post Content:'.db_output($results['post_content']). '<br/>';
		$string .= 'Post Type:'.db_output($results['post_type']). '<br/>';
		$string .= 'Date Created:'.db_output($results['date_created']). '<br/>';
		$string .= 'User name:'.db_output($results['user_name']). '<br/>';	
		$string .= 'Tags:'.db_output($results['tags']). '<br/><br/>';			
		
		echo $string;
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
	
	@$_GET['message'] = mysql_num_rows($value['execution']) == 0 ? "Nothing was found. Please try again." : '';
	
	echo @$_GET['message'];	// Output any message intented for the user
	
	global_unset();
	db_close();
}

function output_comments($article_id)
{
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';
	
	$current_page = numbers_only(@$_GET['com']);
	$table_columns = 'writing_comment.comment_content, 
	writing_comment.date_created, 
	writing_comment.id,
	member_person.user_name, 
	writing_commentvotes.total_votes, 
	writing_comment.date_edited';
	
	$tables = 'writing_comment, 
	member_person, 
	writing_commentvotes';
	
	$where_condition = "WHERE writing_comment.post_id_origin='".$_SESSION['post_id'] ."'
	AND writing_comment.id = writing_commentvotes.comment_id
	AND writing_comment.user_id = member_person.id ORDER BY writing_comment.date_created DESC";
	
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
		echo "User Name: ", db_output($results['user_name'])."<br/>";
		echo "RATING: ". db_output($results['total_votes']) ."<br/>";
		echo !empty($results['date_edited']) ? "Edited: ".db_output($results['date_edited'])."<br/>" : '';
		
		if (validate_user(@$_SESSION['user_id'], $member_status))
		{
		 echo '<form id="form1" name="form1" method="post" action="#'.$i .'">
		<input type="hidden" name="comment" value="'.$results['id'].'"/>
		<input type="submit" name="positive_rating" id="button" value="+" />
		<input type="submit" name="negative_rating" id="button" value="-" />			
		</form>' ;
		}
		
							
	}
	// If the user isn't logged in, then they not allow to SEE the form for making comments
	if (validate_user(@$_SESSION['user_id'], $member_status))
	{
		echo "<form id='form1' name='form1' method='post' action='?data={$article_id}'>";
		echo '<textarea name="comment" id="textarea" cols="45" rows="5"></textarea>';
		echo '<input type="submit" name="new_comment" id="button" value="Submit" />';
		echo '</form>';
	}		
	echo "</div>";

	// Use the data obtained by pagination_script to print out pages for the comment produced
	numbered_pages ($value['total_pages'], $value['current_page'], 'com');
}
function submit_comment($object_id)
{

	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';
	$user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Guest_Only';
	$ip_address = max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);

	if(!empty($_POST['new_comment']) && (validate_user(@$_SESSION['user_id'], $member_status)) && anti_spam_timer ($user_id, $member_status, $ip_address))
	{	
		db_connect('submission');
		
	 	$execute = db_query("SELECT * from writing_submissions where submission_id = '{$object_id}' and visible='1' and comments_enabled='1'");
		$exists = mysql_num_rows($execute);
	
		if ($exists != 0) 
		{
			$results			= mysql_fetch_assoc($execute);
			
			$generated_id 		= random_char_generator(ID_LENGTH);
			$generated_id 		= chk_rand_duplicate ($generated_id, "SELECT id FROM writing_comment WHERE id='{$generated_id}'");
	
			$comment_text		= max_length ($_POST['comment'], MAX_LENGTH_COMMENT);
		
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
			
			$owner_user_id		= $results['user_id'];	// NO NEED TO SANITIZE
			$commenter_user_id	= !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Guest_Only';// NO NEED TO SANITIZE
			$is_mother			= 9; // 9 = NOT APPLICABLE
			$comment_root_mother= $generated_id; // NO (NOT THE FIRST COMMENT TO REPLY TO ANOTHER EXISTING COMMENT)
			$replying_to_comment= 0; // NO (NOT REPLYING TO ANY COMMENTS)
			$post_id_origin		= $object_id;
			
			db_query("Insert into writing_comment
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
			
			db_query("Insert into writing_commentvotes (comment_id) Values ('{$generated_id}')");
			echo "Post is a success";
		}
		else
		{
			echo 'An error has occured';
		}
		
	}
	db_connect('submission');
}
function output_votes($image_name)
{
	$execute = db_query ("SELECT * from writing_votes 
	where submission_id = '{$image_name}'");
	
	while($results = mysql_fetch_assoc($execute))
	{
		$average_rating = @($results['tallied_vote_value'] / $results['total_votes']). '<br/>';
	}
	
	$string = $average_rating;
	
	return $string;

}
function submit_vote ($vote_type = '')
{
	$user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : sha1(max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP));
	if($vote_type == '+' || $vote_type == '-')
	{
		$comment_id = !empty($_POST['comment']) ? numbers_and_letters_only($_POST['comment']) : 0;
		
		$execute = db_query ("SELECT * from writing_votehistory WHERE sub_com_id='{$comment_id}' 
		AND type = 'comment'
		AND user_id = '".$user_id."'");
		$exists = mysql_num_rows ($execute);
		
		$execute = db_query ("SELECT id from writing_comment WHERE id='{$comment_id}'");
		$comment_exists = mysql_num_rows($execute);
		
		if ($comment_id !='0' && $exists == 0 && $comment_exists != 0)
		{
			db_query("UPDATE writing_commentvotes SET total_votes = total_votes {$vote_type} 1 WHERE comment_id='{$comment_id}'");
			db_query("INSERT INTO writing_votehistory (sub_com_id, type, user_id) 
			VALUES ('{$comment_id}', 'comment', '".$user_id."')");
		}
		else
		{
			echo 'you voted already';
		}
	}
	else if ($vote_type == 'flag')
	{
		$article_id = !empty($_POST['article']) ? numbers_and_letters_only($_POST['article']) : 0;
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
		
		
		$execute = db_query ("SELECT * from writing_votehistory WHERE sub_com_id='{$article_id}' 
		AND type = 'flag'
		AND user_id = '".$user_id."'");
		$exists = mysql_num_rows ($execute);
		
		$execute = db_query ("SELECT submission_id from writing_submissions WHERE submission_id='{$article_id}'");
		$article_exists = mysql_num_rows($execute);
		
		if ($article_id !='0' && !empty($flag_column) && $exists == 0 && $article_exists != 0)
		{
			db_query("UPDATE writing_flags SET {$flag_column} = {$flag_column} + 1 WHERE submission_id='{$article_id}'");
			db_query("INSERT INTO writing_votehistory (sub_com_id, type, user_id) 
			VALUES ('{$article_id}', 'flag', '".$user_id."')");
		}
		else
		{
			echo 'you voted already';
		}
	}
	else 
	{
		$comment_id = !empty($_POST['article']) ? numbers_and_letters_only($_POST['article']) : 0;
		$vote_value = !empty($_POST['rating'])  && $_POST['rating'] <= 10? numbers_only($_POST['rating']) : 0;
		
		$execute = db_query ("SELECT * from writing_votehistory WHERE sub_com_id='{$comment_id}' 
		AND type = 'post'
		AND user_id = '".$user_id."'");
		$exists = mysql_num_rows ($execute);
		
		$execute = db_query ("SELECT submission_id from writing_submissions WHERE submission_id='{$comment_id}'");
		$article_exists = mysql_num_rows($execute);
		
		if ($comment_id !='0' && $vote_value !='0' && $exists == 0 && $article_exists != 0)
		{
			db_query("UPDATE writing_votes SET total_votes = total_votes + 1, tallied_vote_value ='{$vote_value}' WHERE submission_id='{$comment_id}'");
			db_query("INSERT INTO writing_votehistory (sub_com_id, type, user_id) 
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